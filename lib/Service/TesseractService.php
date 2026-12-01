<?php
declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2018 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Files_FullTextSearch_Tesseract\Service;

use OCP\EventDispatcher\GenericEvent;
use OCP\Files\File;
use OCP\Files_FullTextSearch\Model\AFilesDocument;
use OCP\FullTextSearch\Model\IIndexDocument;
use OCP\FullTextSearch\Model\ISearchRequest;
use OCP\Http\Client\IClientService;
use RuntimeException;

class TesseractService {

	private const MIME_TYPES = [
		'png' => 'image/png',
		'jpg' => 'image/jpeg',
		'jpeg' => 'image/jpeg',
		'tif' => 'image/tiff',
		'tiff' => 'image/tiff',
		'djvu' => 'image/vnd.djvu',
		'pdf' => 'application/pdf',
	];

	public function __construct(
		private ConfigService $configService,
		private IClientService $clientService,
	) {
	}

	public function onFileIndexing(GenericEvent $event): void {
		$file = $event->getArgument('file');
		$document = $event->getArgument('document');
		if (!$file instanceof File || !$document instanceof AFilesDocument
			|| !$document instanceof IIndexDocument || !$this->configService->isEnabled()) {
			return;
		}

		$mimeType = strtolower(trim(explode(';', $document->getMimetype(), 2)[0]));
		if ($mimeType === 'application/octet-stream') {
			$mimeType = self::MIME_TYPES[strtolower($file->getExtension())] ?? '';
		}
		$isPdf = $mimeType === 'application/pdf';
		if (!in_array($mimeType, self::MIME_TYPES, true) || ($isPdf && !$this->configService->isPdfEnabled())) {
			return;
		}

		$content = $this->extractText($file, $mimeType, $isPdf);
		if ($content === '') {
			return;
		}
		if ($isPdf) {
			$document->addPart('ocr', $content);
		} else {
			$document->setContent($content);
		}
	}

	public function onSearchRequest(GenericEvent $event): void {
		$request = $event->getArgument('request');
		if ($request instanceof ISearchRequest) {
			$request->addPart('ocr');
		}
	}

	private function extractText(File $file, string $mimeType, bool $isPdf): string {
		$stream = $file->fopen('r');
		if ($stream === false) {
			throw new RuntimeException('Unable to open the file for OCR.');
		}

		try {
			// The URL is controlled by the server operator, never by file metadata or a request.
			$url = getenv('TIKA_OCR_URL') ?: 'http://tika:9998/rmeta/preset/nextcloud-ocr/text';
			$response = $this->clientService->newClient()->put($url, [
				'body' => $stream,
				'headers' => ['Content-Type' => $mimeType, 'Accept' => 'application/json'],
				'connect_timeout' => 5,
				'timeout' => 165,
				'allow_redirects' => false,
				'nextcloud' => ['allow_local_address' => true],
			]);
			if ($response->getStatusCode() !== 200) {
				throw new RuntimeException('Tika OCR returned HTTP ' . $response->getStatusCode());
			}
			$metadata = json_decode((string)$response->getBody(), true, flags: JSON_THROW_ON_ERROR);
		} finally {
			if (is_resource($stream)) {
				fclose($stream);
			}
		}

		if (!is_array($metadata) || $metadata === [] || !array_is_list($metadata)) {
			throw new RuntimeException('Invalid Tika OCR response.');
		}

		$text = [];
		foreach ($metadata as $item) {
			// The files provider already indexes native PDF text. Only add OCR from inline images.
			if ($isPdf && (($item['tk:embedded-resource-type'] ?? null) !== 'INLINE'
				|| ($item['tk:embedded-depth'] ?? null) !== '1')) {
				continue;
			}
			$type = $item['Content-Type'] ?? '';
			$content = $item['tk:content'] ?? '';
			if (is_string($type) && str_starts_with($type, 'image/') && is_string($content) && trim($content) !== '') {
				$text[] = trim($content);
			}
		}

		return implode("\n", array_unique($text));
	}
}
