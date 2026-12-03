<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows;

enum FlowCategory: string
{
    case SignUp = 'SIGN_UP';
    case SignIn = 'SIGN_IN';
    case AppointmentBooking = 'APPOINTMENT_BOOKING';
    case LeadGeneration = 'LEAD_GENERATION';
    case ContactUs = 'CONTACT_US';
    case CustomerSupport = 'CUSTOMER_SUPPORT';
    case Survey = 'SURVEY';
    case Other = 'OTHER';
}
