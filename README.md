<!--
  - SPDX-FileCopyrightText: 2018 Nextcloud GmbH and Nextcloud contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
# Full text search - Files - Tesseract OCR

This Nextcloud app sends images and PDFs to Apache Tika for OCR before indexing.
It needs Nextcloud 31–35, PHP 8.2+, Full text search, Full text search - Files,
and a full-text search platform. The app ID and existing OCR and PDF OCR
settings are preserved on upgrade.

## Configure

Run Apache Tika 4.2+ with Tesseract and a `nextcloud-ocr` preset that enables
text recognizers and extracts inline PDF images. Rubilab includes this preset
in `config/tika/tika-config.json`. The app uses
`http://tika:9998/rmeta/preset/nextcloud-ocr/text` by default. Override the
endpoint with `TIKA_OCR_URL` in the Nextcloud service environment if needed.

Enable OCR and, optionally, PDF OCR under **Administration settings › Full text
search › Files - Tesseract OCR**. PDF OCR adds text from inline images to the
`ocr` search part. Native PDF text continues through the Files provider.
OCR languages and resource limits are configured on the Tika server.

Install or update this checkout as `apps/files_fulltextsearch_tesseract`, then
run `php occ upgrade` and `php occ app:enable files_fulltextsearch_tesseract`.
Previously indexed text is reprocessed on the next file update or reindex.

## Develop

```sh
composer install
composer test
composer analyse
```
