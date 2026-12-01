<?php
declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Files_FullTextSearch_Tesseract\Tests\Service;

use OCA\Files_FullTextSearch_Tesseract\Service\ConfigService;
use OCA\Files_FullTextSearch_Tesseract\Service\TesseractService;
use OCP\Files\File;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use RuntimeException;

class TesseractServiceTest extends TestCase {

	public function testOnlyInlineImageTextIsAddedForPdf(): void {
		$response = json_encode([
			['Content-Type' => 'application/pdf', 'tk:content' => 'Native text'],
			['Content-Type' => 'image/jpeg', 'tk:embedded-resource-type' => 'INLINE', 'tk:embedded-depth' => '1', 'tk:content' => ' OCR text '],
			['Content-Type' => 'image/png', 'tk:embedded-resource-type' => 'ATTACHMENT', 'tk:embedded-depth' => '1', 'tk:content' => 'Attached image'],
		], JSON_THROW_ON_ERROR);

		self::assertSame('OCR text', $this->extractText('application/pdf', $response));
	}

	public function testStandaloneImageReturnsOcrText(): void {
		self::assertSame('Image text', $this->extractText('image/png', '[{"Content-Type":"image/png","tk:content":"Image text"}]'));
	}

	public function testAnOverloadedServerReportsAnIndexingError(): void {
		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('Tika OCR returned HTTP 429');
		$this->extractText('image/png', '', 429);
	}

	private function extractText(string $mimeType, string $body, int $status = 200): mixed {
		$stream = fopen('php://temp', 'w+b');
		self::assertIsResource($stream);
		fwrite($stream, 'document bytes');
		rewind($stream);
		$file = $this->createMock(File::class);
		$file->expects(self::once())->method('fopen')->with('r')->willReturn($stream);
		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn($status);
		$response->method('getBody')->willReturn($body);
		$client = $this->createMock(IClient::class);
		$client->expects(self::once())->method('put')->willReturnCallback(
			static function (string $url, array $options) use ($response, $mimeType): IResponse {
				self::assertStringContainsString('/rmeta/preset/nextcloud-ocr/text', $url);
				self::assertSame($mimeType, $options['headers']['Content-Type']);
				self::assertFalse($options['allow_redirects']);
				self::assertSame('document bytes', stream_get_contents($options['body']));

				return $response;
			}
		);
		$clientService = $this->createMock(IClientService::class);
		$clientService->method('newClient')->willReturn($client);
		$service = new TesseractService($this->createMock(ConfigService::class), $clientService);
		$method = new ReflectionMethod($service, 'extractText');

		try {
			return $method->invoke($service, $file, $mimeType, $mimeType === 'application/pdf');
		} finally {
			self::assertFalse(is_resource($stream));
		}
	}
}
