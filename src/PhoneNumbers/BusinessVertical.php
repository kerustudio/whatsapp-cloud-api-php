<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\PhoneNumbers;

/**
 * The business category shown on the profile, such as "Beauty, Spa, and Salon".
 */
enum BusinessVertical: string
{
    case Alcohol = 'ALCOHOL';
    case Apparel = 'APPAREL';
    case Auto = 'AUTO';
    case Beauty = 'BEAUTY';
    case Education = 'EDU';
    case Entertainment = 'ENTERTAIN';
    case EventPlanning = 'EVENT_PLAN';
    case Finance = 'FINANCE';
    case Government = 'GOVT';
    case Grocery = 'GROCERY';
    case Health = 'HEALTH';
    case Hotel = 'HOTEL';
    case NonProfit = 'NONPROFIT';
    case OnlineGambling = 'ONLINE_GAMBLING';
    case OverTheCounterDrugs = 'OTC_DRUGS';
    case Other = 'OTHER';
    case PhysicalGambling = 'PHYSICAL_GAMBLING';
    case ProfessionalServices = 'PROF_SERVICES';
    case Restaurant = 'RESTAURANT';
    case Retail = 'RETAIL';
    case Travel = 'TRAVEL';
}
