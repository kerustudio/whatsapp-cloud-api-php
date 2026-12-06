<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\MarketingMessages;

/**
 * An automatic creative optimization Meta can apply to marketing messages. Meta has paused text
 * overlays, image animation and image background generation.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/send-marketing-messages#automatic-creative-optimizations
 */
enum CreativeFeature: string
{
    case ImageBrightnessAndContrast = 'image_brightness_and_contrast';
    case ImageTouchups = 'image_touchups';
    case TextOverlay = 'add_text_overlay';
    case ImageAnimation = 'image_animation';
    case ImageBackground = 'image_background_gen';
    case PromotionTag = 'auto_promotion_tag';
    case HeadlineExtraction = 'text_extraction_for_headline';
    case TapTargetTitleExtraction = 'text_extraction_for_tap_target';
    case ProductExtensions = 'product_extensions';
    case TextFormatting = 'text_formatting_optimization';
}
