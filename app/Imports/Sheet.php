<?php

namespace App\Imports;

use App\Support\Digits;

/**
 * One kind of Excel sheet the super admin downloads and uploads (docs/15-pre-launch.md, part 11).
 * check() reads every row and lists all the errors; save() runs only when there are none, inside
 * one transaction, so a sheet is saved whole or not at all (D-266).
 */
abstract class Sheet
{
    public const TYPES = ['products', 'categories', 'shipping'];

    /** @var list<array{row: ?int, column: ?string, message: string}> */
    protected array $errors = [];

    public static function for(string $type): self
    {
        return match ($type) {
            'products' => new ProductSheet,
            'categories' => new CategorySheet,
            'shipping' => new ShippingSheet,
        };
    }

    /** "products", "categories" or "shipping". */
    abstract public function type(): string;

    /** @return list<string> The database names of the columns, in their order in the sheet. */
    abstract public function keys(): array;

    /** @return list<array<string, string>> The rows the sheet is downloaded with (D-271). */
    abstract public function current(): array;

    /**
     * @param  array<int, array<string, string>>  $rows  Excel row number => key => value.
     * @return list<array{row: ?int, column: ?string, message: string}>
     */
    abstract public function check(array $rows): array;

    /** @return array{created: int, updated: int, same: int} Runs after a check without errors. */
    abstract public function save(): array;

    /** @return array<string, list<string>> key => the values of its dropdown. */
    public function lists(): array
    {
        return [];
    }

    /** @return array<string, string> key => Arabic heading. */
    public function columns(): array
    {
        $columns = [];
        foreach ($this->keys() as $key) {
            $columns[$key] = __('import.'.$this->type().'.columns.'.$key);
        }

        return $columns;
    }

    public function title(): string
    {
        return __('import.'.$this->type().'.title');
    }

    protected function fail(?int $row, ?string $key, string $message): void
    {
        $this->errors[] = ['row' => $row, 'column' => $key ? $this->columns()[$key] : null, 'message' => $message];
    }

    /** Trimmed, with Arabic-Indic digits made Western, like the forms. */
    protected static function number(string $value): string
    {
        return Digits::western(trim($value));
    }

    protected static function length(string $value): int
    {
        return mb_strlen($value);
    }
}
