<?php

namespace JerseyMike\ImsbLink\Tests\Unit;

use JerseyMike\ImsbLink\Support\ImsbColumns;
use JerseyMike\ImsbLink\Tests\TestCase;

class ImsbColumnsTest extends TestCase
{
    public function test_export_headers_combined_layout(): void
    {
        $headers = ImsbColumns::exportHeaders('combined', 'split');

        $this->assertSame(
            ['name', 'company', 'urbanization', 'address', 'sec-address', 'city', 'state', 'zip', 'contactid'],
            $headers,
        );
    }

    public function test_export_headers_split_name_combined_csz(): void
    {
        $headers = ImsbColumns::exportHeaders('split', 'combined');

        $this->assertSame(
            ['fname', 'mname', 'lname', 'company', 'urbanization', 'address', 'sec-address', 'city-state-zip', 'contactid'],
            $headers,
        );
    }

    public function test_truncate_respects_max_length(): void
    {
        $this->assertSame('AAAAAAAAAA', ImsbColumns::truncate('zip', 'AAAAAAAAAABBBB'));
        $this->assertSame('short', ImsbColumns::truncate('zip', 'short'));
        $this->assertNull(ImsbColumns::truncate('zip', null));
    }

    public function test_canonicalize_handles_aliases_and_case(): void
    {
        $this->assertSame('fname', ImsbColumns::canonicalize('First Name'));
        $this->assertSame('lname', ImsbColumns::canonicalize(' LAST NAME '));
        $this->assertSame('contactid', ImsbColumns::canonicalize('ContactID'));
        $this->assertSame('encodedimbno', ImsbColumns::canonicalize('encodedimbno'));
    }

    public function test_escape_formula_neutralises_dangerous_prefixes(): void
    {
        $this->assertSame("'=cmd", ImsbColumns::escapeFormula('=cmd'));
        $this->assertSame("'+1", ImsbColumns::escapeFormula('+1'));
        $this->assertSame("'-x", ImsbColumns::escapeFormula('-x'));
        $this->assertSame("'@bad", ImsbColumns::escapeFormula('@bad'));
        $this->assertSame('safe', ImsbColumns::escapeFormula('safe'));
        $this->assertSame('', ImsbColumns::escapeFormula(''));
        $this->assertNull(ImsbColumns::escapeFormula(null));
    }
}
