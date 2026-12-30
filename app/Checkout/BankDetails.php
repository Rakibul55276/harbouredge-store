<?php

namespace App\Checkout;

/**
 * The bank account customers pay to by bank transfer, as entered in the admin.
 *
 * The structured fields (bank, account name, IBAN) are read first; stores that only filled in the
 * older free-text mailing address of the bank transfer method keep working through that text.
 */
class BankDetails
{
    /**
     * Configuration prefix of the structured fields.
     */
    public const CONFIG = 'sales.payment_methods.harbouredge_bank';

    /**
     * The bank details, or null when nothing is set.
     *
     * @return array{bank_name: ?string, account_name: ?string, iban: ?string, iban_display: ?string, instructions: ?string, details: string, whatsapp: string}|null
     */
    public function get(): ?array
    {
        $bankName = $this->value('bank_name');
        $accountName = $this->value('account_name');
        $iban = self::normaliseIban($this->value('iban'));
        $instructions = $this->value('instructions');
        $legacy = trim((string) core()->getConfigData('sales.payment_methods.moneytransfer.mailing_address'));

        if (! $iban && ! $bankName && ! $accountName && $legacy === '') {
            return null;
        }

        $lines = array_filter([
            $bankName ? trans('shop::app.harbouredge.bank-transfer.bank').': '.$bankName : null,
            $accountName ? trans('shop::app.harbouredge.bank-transfer.account-name').': '.$accountName : null,
            $iban ? 'IBAN: '.self::displayIban($iban) : null,
        ]);

        return [
            'bank_name' => $bankName,
            'account_name' => $accountName,
            'iban' => $iban,
            'iban_display' => $iban ? self::displayIban($iban) : null,
            'instructions' => $instructions,
            'details' => $lines ? implode("\n", $lines) : $legacy,
            'whatsapp' => preg_replace('/\D+/', '', (string) config('harbouredge.whatsapp')),
        ];
    }

    /**
     * An IBAN without spaces, in capitals.
     */
    public static function normaliseIban(?string $iban): ?string
    {
        $iban = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $iban));

        return $iban !== '' ? $iban : null;
    }

    /**
     * An IBAN in groups of four, the way banks print it.
     */
    public static function displayIban(string $iban): string
    {
        return trim(chunk_split($iban, 4, ' '));
    }

    /**
     * One trimmed configuration value, or null when empty.
     */
    protected function value(string $field): ?string
    {
        $value = trim((string) core()->getConfigData(self::CONFIG.'.'.$field));

        return $value !== '' ? $value : null;
    }
}
