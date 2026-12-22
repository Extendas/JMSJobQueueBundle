<?php

declare(strict_types=1);

namespace JMS\JobQueueBundle\Entity\Type;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\ConversionException;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Doctrine\DBAL\Types\Type;

class SafeObjectType extends Type
{
    public const NAME = 'jms_job_safe_object';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getBlobTypeDeclarationSQL($column);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): string
    {
        return serialize($value);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): mixed
    {
        if ($value === null) {
            return null;
        }

        $value = is_resource($value) ? stream_get_contents($value) : $value;

        set_error_handler(function (int $code, string $message) use ($value): bool {
            // DBAL 4 replaced the static factories of ConversionException with dedicated exception classes.
            if (class_exists(ValueNotConvertible::class)) {
                throw ValueNotConvertible::new($value, self::NAME, $message);
            }

            throw ConversionException::conversionFailedUnserialization(self::NAME, $message);
        });

        try {
            return unserialize($value);
        } finally {
            restore_error_handler();
        }
    }

    public function getName(): string
    {
        return self::NAME;
    }

    /**
     * Only used by doctrine/dbal 3, which needs the comment hint to tell this type apart from a plain BLOB.
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
