<?php

declare(strict_types=1);

namespace Lidio\HostedPayment;

/**
 * Values of the "paymentInstruments" field.
 */
final class PaymentInstrument
{
    public const NEW_CARD = 'NewCard';
    public const STORED_CARD = 'StoredCard';
    public const BKM_EXPRESS = 'BKMExpress';
    public const GARANTI_PAY = 'GarantiPay';
    public const MAXIMUM_MOBIL = 'MaximumMobil';
    public const HEPSI_PAY = 'HepsiPay';
    public const YKB_WORLD_PAY = 'YKBWorldPay';
    public const APPLE_PAY = 'ApplePay';
    public const EDENRED = 'Edenred';
    public const EMONEY = 'Emoney';
    public const WIRE_TRANSFER = 'WireTransfer';
    public const DIRECT_WIRE_TRANSFER = 'DirectWireTransfer';
    public const INSTANT_LOAN = 'InstantLoan';
    public const MARKETPLACE_BALANCE = 'MarketplaceBalance';
    public const IDEAL = 'Ideal';
    public const SOFORT = 'Sofort';
    public const SEPA = 'Sepa';
    public const IATA_PAY = 'IATAPay';

    /**
     * Where each instrument's details live inside "paymentInstrumentInfo".
     * Card based instruments are nested under "card".
     *
     * @var array<string, string[]>
     */
    public const INFO_PATHS = [
        self::NEW_CARD => ['card', 'newCard'],
        self::STORED_CARD => ['card', 'storedCard'],
        self::BKM_EXPRESS => ['card', 'bkmExpress'],
        self::GARANTI_PAY => ['card', 'garantiPay'],
        self::MAXIMUM_MOBIL => ['card', 'maximumMobil'],
        self::HEPSI_PAY => ['card', 'hepsiPay'],
        self::YKB_WORLD_PAY => ['card', 'ykbWorldPay'],
        self::APPLE_PAY => ['card', 'applePay'],
        self::EDENRED => ['card', 'edenred'],
        self::EMONEY => ['emoney'],
        self::WIRE_TRANSFER => ['wireTransfer'],
        self::DIRECT_WIRE_TRANSFER => ['directWireTransfer'],
        self::INSTANT_LOAN => ['instantLoan'],
        self::MARKETPLACE_BALANCE => ['marketplaceBalance'],
        self::IDEAL => ['ideal'],
        self::SOFORT => ['sofort'],
        self::SEPA => ['sepa'],
        self::IATA_PAY => ['iataPay'],
    ];

    private function __construct()
    {
    }

    public static function isKnown(string $instrument): bool
    {
        return isset(self::INFO_PATHS[$instrument]);
    }

    public static function isCardBased(string $instrument): bool
    {
        return isset(self::INFO_PATHS[$instrument]) && self::INFO_PATHS[$instrument][0] === 'card';
    }
}
