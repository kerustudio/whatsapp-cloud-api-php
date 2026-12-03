<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments\Methods;

enum PixKeyType: string
{
    case Cpf = 'CPF';
    case Cnpj = 'CNPJ';
    case Email = 'EMAIL';
    case Phone = 'PHONE';
    case Evp = 'EVP';
}
