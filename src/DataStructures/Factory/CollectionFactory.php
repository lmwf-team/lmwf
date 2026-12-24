<?php

declare(strict_types=1);

namespace LMWF\DataStructures\Factory;

use LMWF\DataStructures\AppList;
use LMWF\DataStructures\AppPosIntArray;
use LMWF\DataStructures\AppObject;
use LMWF\DataStructures\ImmutableArray;

final class CollectionFactory
{
    /**
     * @param list<mixed> $list
     */
    public static function createDeepAppList(array $list): AppList
    {
        $data = [];
        foreach ($list as $item) {
            if (is_array($item)) {
                if (array_is_list($item)) {
                    $data[] = self::createDeepAppList($item);
                } else {
                    $onlyStringKeys = true;
                    foreach ($item as $key => $_) {
                        if (is_int($key)) {
                            $onlyStringKeys = false;
                            break;
                        }
                    }
                    if ($onlyStringKeys) {
                        // @phpstan-ignore argument.type
                        $data[] = self::createDeepAppObject($item);
                    }
                }
            } else {
                $data[] = $item;
            }
        }

        return new AppList($data);
    }

    /**
     * @param array<string, mixed> $dataRaw
     * @return AppObject<mixed>
     * @todo Delete this method, make AppObject (and AppList) handle it, this
     * would result in less imports (CollectionFactory), more predictable
     * (AppObjects and AppArrays never store arrays), stronger typing
     * (null|scalar|object instead of mixed).
     */
    public static function createDeepAppObject(array $dataRaw): AppObject
    {
        $dataRawPrepared = self::prepareRawData($dataRaw);

        // AppObject already checks the type anyway
        // @phpstan-ignore argument.type
        return new AppObject($dataRawPrepared);
    }

    /**
     * @param array<string|int, mixed> $dataRaw
     * @return array<int|string, mixed>
     */
    private static function prepareRawData(array $dataRaw): array
    {
        $data = [];
        foreach ($dataRaw as $key => $value) {
            if (is_array($value)) {
                if (array_is_list($value)) {
                    // AppList already checks the type anyway
                    // @phpstan-ignore argument.type
                    $data[$key] = new AppList(self::prepareRawData($value));
                } else {
                    // @todo Duplicate section of code with createDeepAppList
                    $onlyStringKeys = true;
                    $onlyIntKeys = true;
                    foreach ($value as $subKey => $_) {
                        if (is_int($subKey)) {
                            $onlyStringKeys = false;
                        } elseif (is_string($subKey)) {
                            $onlyIntKeys = false;
                        }
                    }
                    if ($onlyStringKeys) {
                        // AppObject already checks the type anyway
                        // @phpstan-ignore argument.type
                        $data[$key] = new AppObject(self::prepareRawData($value));
                    } elseif ($onlyIntKeys) {
                        // AppPosIntArray already checks the type anyway
                        // @phpstan-ignore argument.type
                        $data[$key] = new AppPosIntArray(self::prepareRawData($value));
                    } else {
                        $data[$key] = $value;
                    }
                }
            } else {
                $data[$key] = $value;
            }
        }

        return $data;
    }
}
