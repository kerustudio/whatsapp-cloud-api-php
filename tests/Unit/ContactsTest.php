<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Contacts;
use KeruStudio\WhatsAppCloudApi\Messages\Contacts\Address;
use KeruStudio\WhatsAppCloudApi\Messages\Contacts\Contact;

it('builds Meta\'s contact card example', function (): void {
    $contact = Contact::named('Barbara J. Johnson')
        ->name(first: 'Barbara', last: 'Johnson', middle: 'Joana', prefix: 'Dr.', suffix: 'Esq.')
        ->address(new Address('1 Lucky Shrub Way', 'Menlo Park', 'CA', '94025', 'United States', 'US', 'Work'))
        ->birthday(new DateTimeImmutable('1999-01-23'))
        ->email('bjohnson@luckyshrub.com', 'Work')
        ->organization('Lucky Shrub', 'Legal', 'Lead Counsel')
        ->phone('+16505559999', 'Landline')
        ->phone('+19175559999', 'Mobile', '19175559999')
        ->url('https://www.luckyshrub.com', 'Company');

    expect(Contacts::to('16505551234')->contact($contact)->toArray())->toBe([
        'messaging_product' => 'whatsapp',
        'recipient_type' => 'individual',
        'to' => '16505551234',
        'type' => 'contacts',
        'contacts' => [[
            'addresses' => [['street' => '1 Lucky Shrub Way', 'city' => 'Menlo Park', 'state' => 'CA', 'zip' => '94025', 'country' => 'United States', 'country_code' => 'US', 'type' => 'Work']],
            'birthday' => '1999-01-23',
            'emails' => [['email' => 'bjohnson@luckyshrub.com', 'type' => 'Work']],
            'name' => ['formatted_name' => 'Barbara J. Johnson', 'first_name' => 'Barbara', 'last_name' => 'Johnson', 'middle_name' => 'Joana', 'prefix' => 'Dr.', 'suffix' => 'Esq.'],
            'org' => ['company' => 'Lucky Shrub', 'department' => 'Legal', 'title' => 'Lead Counsel'],
            'phones' => [['phone' => '+16505559999', 'type' => 'Landline'], ['phone' => '+19175559999', 'type' => 'Mobile', 'wa_id' => '19175559999']],
            'urls' => [['url' => 'https://www.luckyshrub.com', 'type' => 'Company']],
        ]],
    ]);
});

it('sends just a name when that is all there is', function (): void {
    expect(Contacts::to('16505551234')->contact(Contact::named('Front desk'))->toArray()['contacts'])->toBe([['name' => ['formatted_name' => 'Front desk']]]);
});

it('refuses invalid contact cards', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidMessage::class, $message);
})->with([
    'no contacts' => [fn (): array => Contacts::to('16505551234')->toArray(), 'contacts message needs a contact'],
    'too many contacts' => [fn (): Contacts => Contacts::make()->contact(...array_fill(0, 258, Contact::named('A'))), 'between 1 and 257'],
    'blank name' => [fn (): Contact => Contact::named(''), 'contact name is empty'],
    'bad email' => [fn (): Contact => Contact::named('A')->email('not-an-email'), 'not an email address'],
    'bad birthday format' => [fn (): Contact => Contact::named('A')->birthday('23/01/1999'), 'not a YYYY-MM-DD date'],
    'impossible birthday' => [fn (): Contact => Contact::named('A')->birthday('1999-02-30'), 'not a YYYY-MM-DD date'],
]);
