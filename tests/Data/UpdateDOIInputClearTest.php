<?php

declare(strict_types=1);

use VincentAuger\DataCiteSdk\Data\Affiliations\PublisherData;
use VincentAuger\DataCiteSdk\Data\UpdateDOIInput;
use VincentAuger\DataCiteSdk\Enums\ClearableField;

it('leaves unset fields out of the update', function (): void {
    $data = (new UpdateDOIInput(version: '2.0'))->toArray();

    expect($data)->toBe(['version' => '2.0']);
});

it('sends a cleared field as null', function (ClearableField $field): void {
    $data = (new UpdateDOIInput(clear: [$field]))->toArray();

    expect($data)->toHaveKey($field->value);
    expect($data[$field->value])->toBeNull();
})->with([
    ClearableField::LANGUAGE,
    ClearableField::VERSION,
    ClearableField::URL,
    ClearableField::PUBLICATION_YEAR,
]);

it('clears the publisher by sending a null name', function (): void {
    $data = (new UpdateDOIInput(clear: [ClearableField::PUBLISHER]))->toArray();

    expect($data)->toBe(['publisher' => ['name' => null]]);
});

it('does not refuse an update that only clears a field', function (): void {
    expect(fn (): array => (new UpdateDOIInput(clear: [ClearableField::LANGUAGE]))->toArray())
        ->not->toThrow(InvalidArgumentException::class);
});

it('still refuses an update that neither sets nor clears anything', function (): void {
    expect(fn (): array => (new UpdateDOIInput)->toArray())
        ->toThrow(InvalidArgumentException::class, 'At least one field must be set or cleared');
});

it('combines set and cleared fields', function (): void {
    $data = (new UpdateDOIInput(
        version: '2.0',
        clear: [ClearableField::LANGUAGE, ClearableField::URL],
    ))->toArray();

    expect($data)->toBe([
        'version' => '2.0',
        'language' => null,
        'url' => null,
    ]);
});

it('refuses to set and clear the same field', function (array $arguments): void {
    expect(fn (): UpdateDOIInput => new UpdateDOIInput(...$arguments))
        ->toThrow(InvalidArgumentException::class, 'Cannot both set and clear');
})->with([
    'language' => [['language' => 'en', 'clear' => [ClearableField::LANGUAGE]]],
    'publicationYear' => [['publicationYear' => 2024, 'clear' => [ClearableField::PUBLICATION_YEAR]]],
    'publisher' => [['publisher' => new PublisherData('Example', null, null, null, null), 'clear' => [ClearableField::PUBLISHER]]],
]);
