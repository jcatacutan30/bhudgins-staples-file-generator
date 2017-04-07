<?php

namespace staples{

    class Generator {

        static $Name = '';

        public static function ParsePlaceholders($subject, $params) {

            foreach ($params as $key => $value)
                $subject = str_replace('{{' . $key . '}}', $value, $subject);

            return $subject;
        }

        public static function CleanRecord($record) {

            foreach ($record as $key => $value) {

                $with_quotes = false;

                if (strpos($value, '"') !== false) {
                    $value = str_replace('"', '""', $value);
                    $with_quotes = true;
                }

                if (strpos($value, ',') !== false)
                    $with_quotes = true;

                if ($with_quotes == true)
                    $record[$key] = '"' . $value . '"';
                else
                    $record[$key] = $value;
            }

            return implode($record, ',') . PHP_EOL;
        }

        private static function GetSkuCode($item) {

            $result = DatabaseLocal::Query(
                self::ParsePlaceholders(
                    \Vars::SKU_CODE_QUERY,
                    array('SKU' => $item->CustomLabel)
                )
            );

            if ($result->RowCount == 0) {

                $sku_code = dechex($item->ProductColorID) . '_'
                            . dechex($item->UnitID) . '_'
                            . dechex($item->DesignID);

                DatabaseLocal::Query(
                    self::ParsePlaceholders(
                        \Vars::SKU_CODE_INSERT,
                        array(
                            'SKU' => $item->CustomLabel,
                            'SKU_CODE' => $sku_code
                        )
                    ), null, false
                );

                return $sku_code;
            }
            else {
                return $result->Items[0]->SkuCode;
            }
        }

        private static function GetAmazonAsin($label) {

            if (isset(\Vars::$ASIN_CACHE[$label]))
                return \Vars::$ASIN_CACHE[$label];

            echo 'Cannot find ASIN' . PHP_EOL;
            throw new ErrorException ("Cannot find ASIN of " . $label);
        }

        private static function GetBarcode($label) {

            $result = Database::Query(
                self::ParsePlaceholders(
                    \Vars::SKU_EAN_QUERY,
                    array('SKU' => $label)
                )
            );

            if ($result->RowCount == 0)
                throw new ErrorException ("Cannot find EAN of " . $item->CustomLabel);

            return $result->Items[0]->f_gtin;
        }

        private static function GetPackagingDimensions($item) {

            $hc_iph6_pack = (object) array('Length' => 5.71, 'Width' => 3.54, 'Height' => 0.55);
            $hc_iph6p_pack = (object) array('Length' => 6.50, 'Width' => 3.54, 'Height' => 0.55);
            $lb_ipadmini_pack = (object) array('Length' => 8.62, 'Width' => 5.94, 'Height' => 0.83);
            $ipadair_pack = (object) array('Length' => 10.16, 'Width' => 7.87, 'Height' => 0.79);


            // The only ones available in US manufacturing
            $dimensions = array (
                'HC-IPH5' => $hc_iph6_pack,
                'HC-IPH5C' => $hc_iph6_pack,
                'HC-IPH6' => $hc_iph6_pack,
                'HC-IPH6P' => $hc_iph6p_pack,
                'HC-IPH7' => $hc_iph6_pack,
                'HC-IPH7P' => $hc_iph6p_pack,

                'TP-IPH5' => $hc_iph6_pack,
                'TP-IPH5C' => $hc_iph6_pack,
                'TP-IPH6' => $hc_iph6_pack,
                'TP-IPH6P' => $hc_iph6p_pack,
                'TP-IPH7' => $hc_iph6_pack,
                'TP-IPH7P' => $hc_iph6p_pack,

                'LB-IPADMINI' => $lb_ipadmini_pack,
                'LB-IPADAIR' => $ipadair_pack
            );

            $code = $item->ProductCode . '-' . $item->UnitLabel;

            if (!isset($dimensions[$code]))
                throw new ErrorException('Dimension for the packaging of ' . $code . ' was not found.');

            return $dimensions[$code];
        }

        private static function ShortDescription($description) {

            $exp = explode('%0d%0a', $description);
            $description = $exp[0];
            $description = str_replace('%0d', '', $description);
            $description = str_replace('%0a', '', $description);
            $description = str_replace('</p>', '', $description);
            $description = str_replace('<p>', '', $description);
            return $description;
        }

        private static function ExtendedDescription($description) {

            $description = str_replace('%0d', '', $description);
            $description = str_replace('%0a', '', $description);
            $description = str_replace('<span class="emphasize">', '<strong>', $description);
            $description = str_replace('</span>', '</strong>', $description);
            return $description;
        }

        private static function SkuDescription($item) {

            $sku_desc = 'CASE FOR ' . $item->UnitDescription;

            if (strlen($sku_desc) > 30)
                $sku_desc = 'CASE ' . $item->UnitDescription;

            if (strlen($sku_desc) > 30)
                $sku_desc = 'CASE FOR' . $item->UnitBrandModel;

            if (strlen($sku_desc) > 30)
                $sku_desc = 'CASE ' . $item->UnitBrandModel;

            if (strlen($sku_desc) > 30)
                throw new ErrorException('Cannot create SKUDescription for ' . $item->UnitLabel . ' - ' . $item->UnitDescription);

            return $sku_desc;
        }

        public static function SetRecord($item) {

            $record = implode('<{_SEP_}>', \Vars::$FILE_DEFAULT_VALUES);

            $sku_code = self::GetSkuCode($item);
            $dimensions = self::GetPackagingDimensions($item);

            self::Debug('Fetching EAN...');
            $barcode = self::GetBarcode($item->CustomLabel);

            self::Debug('Fetching ASIN...');
            $asin = self::GetAmazonAsin($item->CustomLabel);

            $extended_description = self::ExtendedDescription($item->Description);
            $short_description = self::ShortDescription($item->Description);
            $sku_description = self::SkuDescription($item);

            /*
            echo $item->CustomLabel . ' --- '
            . $sku_code . ' (' . strlen($sku_code) . ') --- '
            . $asin . ' (' . strlen($asin) . ') --- '
            . $barcode . ' (' . strlen($barcode) . ')'
            . PHP_EOL;
            */

            $values = array(
                'SKU_CODE' => $sku_code,
                'SKU' => $item->CustomLabel,
                'ITEM_TITLE' => $item->ImageAlt,
                'BRAND_NAME' => $item->BrandName,
                'DESCRIPTION' => strtoupper($sku_description),
                'EAN' => $barcode,
                'PO_COST' => $item->Price,
                'PO_COST_FREIGHT' => (($item->Price * 1) + 1.99),
                'SELLING_PRICE' => (($item->Price * 1) + 1.99),
                'LENGTH' => $dimensions->Length,
                'WIDTH' => $dimensions->Width,
                'HEIGHT' => $dimensions->Height,
                'WEIGHT' => $item->WeightLbs,
                'AMAZON_ASIN' => $asin,
                'SHORT_DESCRIPTION' => $short_description,
                'EXTENDED_DESCRIPTION' => $extended_description,
                'IMAGE_URL' => $item->ImageURL,
                'FEATURES' => $item->Features,
                'PRODUCT_CODE' => $item->ProductCode,
                'COLOR_CODE' => $item->ColorCode,
                'MAIN_UNIT_CODE' => $item->MainUnitLabel,
                'STATIC_UNIT_CODE' => $item->StaticUnitLabel,
                'BRAND_LABEL' => $item->BrandLabel,
                'LINEUP_LABEL' => $item->LineupLabel,
                'DESIGN_LABEL' => $item->DesignLabel,
                'UNIT_LABEL' => $item->UnitLabel
            );

            $record = self::ParsePlaceholders($record, $values);
            return explode('<{_SEP_}>', $record);
        }

        public static function Debug($debug) {

            echo $debug . PHP_EOL;
            $fh = fopen('../debug_' . self::$Name, 'a');
            fwrite($fh, $debug . "\r\n");
            fclose($fh);
        }

        public static function ErrorLog($log) {

            self::Debug($log);
            $fh = fopen('../errors_' . self::$Name, 'a');
            fwrite($fh, $log . "\r\n");
            fclose($fh);
        }
    }
}
