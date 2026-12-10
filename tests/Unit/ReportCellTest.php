<?php

use App\Support\Reporting\ReportCell;

it('keeps valid phone numbers untouched by the formula-injection guard', function (string $phone) {
    expect(ReportCell::phone($phone))->toBe($phone)
        ->and(ReportCell::text($phone))->toBe("'".$phone);
})->with([
    '+62 dengan spasi' => ['+62 812-3456-7890'],
    '+62 polos' => ['+628123456789'],
    '+62 dengan tanda kurung' => ['+62 (812) 3456-7890'],
]);

it('still shields phone-ish values that are not valid phone numbers', function () {
    expect(ReportCell::phone('+1+2+3'))->toBe("'+1+2+3")
        ->and(ReportCell::phone('+'))->toBe("'+")
        ->and(ReportCell::phone('=SUM(A1:A9)'))->toBe("'=SUM(A1:A9)")
        ->and(ReportCell::phone('@cmd'))->toBe("'@cmd")
        ->and(ReportCell::phone('-1+1'))->toBe("'-1+1");
});

it('returns the blank placeholder for empty phone values', function () {
    expect(ReportCell::phone(null))->toBe(ReportCell::BLANK)
        ->and(ReportCell::phone(''))->toBe(ReportCell::BLANK)
        ->and(ReportCell::phone('   '))->toBe(ReportCell::BLANK);
});
