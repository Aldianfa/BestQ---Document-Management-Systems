<?php

namespace Tests\Unit;

use App\Services\GoogleDriveUrlValidator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class GoogleDriveUrlValidatorTest extends TestCase
{
    protected GoogleDriveUrlValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new GoogleDriveUrlValidator();
    }

    public function test_validates_google_drive_and_docs_urls(): void
    {
        $validUrls = [
            'https://drive.google.com/file/d/1A2B3C4D5E6F7G8H9I0J/view?usp=sharing',
            'https://docs.google.com/document/d/1XyZ9876543210/edit',
            'https://docs.google.com/spreadsheets/d/1S_p-r-e-a-d/edit#gid=0',
            'https://docs.google.com/presentation/d/1P-r-e-s-e-n-t/edit',
            'https://drive.google.com/open?id=1A2B3C4D5E6F',
            'https://drive.google.com/uc?id=1A2B3C4D5E6F',
            'https://drive.google.com/drive/folders/1FolderIdXYZ',
        ];

        foreach ($validUrls as $url) {
            $this->assertTrue($this->validator->isValid($url), "Failed asserting that {$url} is valid");
        }
    }

    public function test_rejects_invalid_urls(): void
    {
        $invalidUrls = [
            'http://drive.google.com/file/d/123/view', // HTTP not HTTPS
            'https://evil-drive.google.com/file/d/123/view', // Subdomain spoofing
            'https://example.com/file.pdf', // External domain
            'https://user:password@drive.google.com/file/d/123', // Credential injection
            'javascript:alert(1)', // Scheme injection
            'not a url at all',
            '',
        ];

        foreach ($invalidUrls as $url) {
            $this->assertFalse($this->validator->isValid($url), "Failed asserting that {$url} is rejected");
        }
    }

    public function test_extracts_file_id_correctly(): void
    {
        $this->assertEquals(
            '1A2B3C4D5E6F7G',
            $this->validator->extractFileId('https://drive.google.com/file/d/1A2B3C4D5E6F7G/view?usp=sharing')
        );

        $this->assertEquals(
            'DOC_ID_123',
            $this->validator->extractFileId('https://docs.google.com/document/d/DOC_ID_123/edit')
        );

        $this->assertEquals(
            'SHEET_ID_456',
            $this->validator->extractFileId('https://docs.google.com/spreadsheets/d/SHEET_ID_456/edit#gid=0')
        );

        $this->assertEquals(
            'OPEN_PARAM_789',
            $this->validator->extractFileId('https://drive.google.com/open?id=OPEN_PARAM_789')
        );
    }

    public function test_normalize_throws_exception_on_invalid_url(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->validator->normalize('https://dropbox.com/s/12345/file.pdf');
    }
}
