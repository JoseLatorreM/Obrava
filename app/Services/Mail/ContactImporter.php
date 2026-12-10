<?php

namespace App\Services\Mail;

use App\Enums\ContactStatus;
use App\Models\EmailContact;
use App\Models\EmailList;
use App\Models\EmailSuppression;
use App\Services\Mail\Data\ImportResult;
use InvalidArgumentException;

/**
 * Importa contactos desde CSV a una lista.
 *
 * Valida el correo, deduplica contra la lista y el propio archivo, y descarta
 * cualquier dirección que esté en la lista de supresión. No envía nada.
 */
final class ContactImporter
{
    private const CHUNK = 500;

    private const MAX_ERRORS = 5;

    private const EMAIL_HEADERS = ['email', 'correo', 'e-mail', 'mail', 'correo electronico'];

    private const NAME_HEADERS = ['nombre', 'name', 'contacto', 'nombre completo'];

    private const COMPANY_HEADERS = ['empresa', 'company', 'organizacion', 'organización', 'razon social', 'razón social'];

    public function import(EmailList $list, string $path, string $consentSource): ImportResult
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException('No se puede leer el archivo: '.$path);
        }

        $rows = $this->rows($path);
        $existing = EmailContact::query()
            ->where('email_list_id', $list->id)
            ->pluck('email')
            ->flip()
            ->all();
        $suppressed = EmailSuppression::query()->pluck('email')->flip()->all();

        $created = 0;
        $duplicates = 0;
        $invalid = 0;
        $suppressedCount = 0;
        $errors = [];
        $buffer = [];
        $now = now();
        $source = mb_substr(trim($consentSource), 0, 160);

        foreach ($rows as $index => $row) {
            $email = mb_strtolower(trim((string) ($row['email'] ?? '')));

            if ($email === '') {
                continue;
            }

            if (mb_strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $invalid++;
                $this->rememberError($errors, $index + 1, 'Correo inválido: '.$email);

                continue;
            }

            if (isset($suppressed[$email])) {
                $suppressedCount++;

                continue;
            }

            if (isset($existing[$email])) {
                $duplicates++;

                continue;
            }

            $existing[$email] = true;

            $buffer[] = [
                'email_list_id' => $list->id,
                'email' => $email,
                'name' => $this->clean($row['name'] ?? null, 160),
                'company_name' => $this->clean($row['company'] ?? null, 160),
                'status' => ContactStatus::Suscrito->value,
                'consent_source' => $source,
                'consent_at' => $now,
                'meta' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $created++;

            if (count($buffer) >= self::CHUNK) {
                EmailContact::insert($buffer);
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            EmailContact::insert($buffer);
        }

        return new ImportResult(
            total: count($rows),
            created: $created,
            duplicates: $duplicates,
            invalid: $invalid,
            suppressed: $suppressedCount,
            errors: $errors,
        );
    }

    /**
     * @return list<array{email: string, name: string, company: string}>
     */
    private function rows(string $path): array
    {
        $content = (string) file_get_contents($path);

        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = (string) mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $content = (string) preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $delimiter = $this->delimiter($content);

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $first = fgetcsv($handle, 0, $delimiter, '"', '');
        $first = is_array($first) ? $first : [];
        $map = $this->mapHeader($first);
        $rows = [];

        if ($map === null) {
            $map = ['email' => 0, 'name' => 1, 'company' => 2];
            $rows[] = $this->row($first, $map);
        }

        while (($cols = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            if ($cols === [null] || $cols === []) {
                continue;
            }

            $rows[] = $this->row($cols, $map);
        }

        fclose($handle);

        return $rows;
    }

    private function delimiter(string $content): string
    {
        $firstLine = strtok($content, "\n") ?: '';

        return substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
    }

    /**
     * @param  list<string|null>  $header
     * @return array{email: int, name: int, company: int}|null
     */
    private function mapHeader(array $header): ?array
    {
        $map = ['email' => null, 'name' => null, 'company' => null];

        foreach ($header as $index => $column) {
            $name = $this->normalizeHeader((string) $column);

            if ($map['email'] === null && in_array($name, self::EMAIL_HEADERS, true)) {
                $map['email'] = $index;

                continue;
            }

            if ($map['name'] === null && in_array($name, self::NAME_HEADERS, true)) {
                $map['name'] = $index;

                continue;
            }

            if ($map['company'] === null && in_array($name, self::COMPANY_HEADERS, true)) {
                $map['company'] = $index;
            }
        }

        if ($map['email'] === null) {
            return null;
        }

        return [
            'email' => $map['email'],
            'name' => $map['name'] ?? 1,
            'company' => $map['company'] ?? 2,
        ];
    }

    private function normalizeHeader(string $header): string
    {
        $header = mb_strtolower(trim($header));

        return strtr($header, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
    }

    /**
     * @param  array<int, string|null>  $cols
     * @param  array{email: int, name: int, company: int}  $map
     * @return array{email: string, name: string, company: string}
     */
    private function row(array $cols, array $map): array
    {
        return [
            'email' => (string) ($cols[$map['email']] ?? ''),
            'name' => (string) ($cols[$map['name']] ?? ''),
            'company' => (string) ($cols[$map['company']] ?? ''),
        ];
    }

    private function clean(?string $value, int $max): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    /**
     * @param  list<string>  $errors
     */
    private function rememberError(array &$errors, int $line, string $message): void
    {
        if (count($errors) < self::MAX_ERRORS) {
            $errors[] = 'Línea '.$line.': '.$message;
        }
    }
}
