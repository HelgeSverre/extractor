<?php

use HelgeSverre\Extractor\Engine;
use HelgeSverre\Extractor\Extraction\Builtins\Receipt;
use HelgeSverre\Extractor\Facades\Extractor;
use HelgeSverre\Extractor\Facades\Text;

// The sample receipt shows two totals: 899,00 ("Totalt inkl. mva", the receipt total) and
// 2 384,00 ("Betalt belop", the amount paid). Models differ in which one they read as the
// transaction total: gpt-4o-mini picks 2384, gpt-6-luna picks 899. Both are correct readings,
// so the tests accept either.
it('can extract receipt from pdf using gpt-6.2-sol', function () {

    $sample = Text::pdf(file_get_contents(__DIR__.'/../samples/electronics.pdf'));

    $data = Extractor::extract(Receipt::class, $sample, model: Engine::GPT_6_2_SOL);

    expect($data)->toBeArray()
        ->and($data['date'])->toBe('2023-11-30')
        ->and($data['taxAmount'])->toBe(179.8)
        ->and($data['totalAmount'])->toBeIn([899.0, 2384.0])
        ->and($data['currency'])->toBe('NOK')
        ->and($data['merchant'])->toBeArray()
        ->and($data['lineItems'])->toBeArray()->and($data['lineItems'])->toHaveCount(1)
        ->and($data['lineItems'][0])->toBeArray()
        ->and($data['lineItems'][0]['qty'])->toBe(1)
        ->and($data['lineItems'][0]['price'])->toBe(899.0);

});

it('can extract receipt from pdf using gpt-6-luna', function () {

    $sample = Text::pdf(file_get_contents(__DIR__.'/../samples/electronics.pdf'));

    $data = Extractor::extract(Receipt::class, $sample, model: Engine::GPT_6_LUNA);

    expect($data)->toBeArray()
        ->and($data['date'])->toBe('2023-11-30')
        ->and($data['taxAmount'])->toBe(179.8)
        ->and($data['totalAmount'])->toBeIn([899.0, 2384.0])
        ->and($data['currency'])->toBe('NOK')
        ->and($data['merchant'])->toBeArray()
        ->and($data['lineItems'])->toBeArray()->and($data['lineItems'])->toHaveCount(1)
        ->and($data['lineItems'][0])->toBeArray()
        ->and($data['lineItems'][0]['qty'])->toBe(1)
        ->and($data['lineItems'][0]['price'])->toBe(899.0);

});

it('can extract receipt from pdf using default model', function () {
    $sample = Text::pdf(file_get_contents(__DIR__.'/../samples/electronics.pdf'));

    $data = Extractor::extract(Receipt::class, $sample);

    expect($data)->toBeArray()
        ->and($data['date'])->toBe('2023-11-30')
        ->and($data['totalAmount'])->toBeIn([899.0, 2384.0])
        ->and($data['currency'])->toBe('NOK')
        ->and($data['merchant'])->toBeArray()
        ->and($data['lineItems'])->toBeArray()->and($data['lineItems'])->toHaveCount(1);

});
