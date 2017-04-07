<?php

namespace staples;

class Vars {

    static $ASIN_CACHE = array();

    const ITEMS_QUERY = "SELECT

        	# CustomLabel
        	CONCAT(REPLACE(CONCAT(\"H\", upc.ProductCode, upc.ColorCode, \"-\"), \"HHCCR-\" , \"HC-\"), unt.UnitLabel, \"-\", lnp.LineupLabel, \"-\", dsn.DesignLabel) AS CustomLabel,

        	# Title
        	UPPER(CONCAT (btl.Title, \" \", ltl.Title, \" \", kwd.Keyword, \" \", vtl.Title)) AS MultiTitle,
        	LENGTH(UPPER(CONCAT (btl.Title, \" \", ltl.Title, \" \", kwd.Keyword, \" \", vtl.Title))) AS TitleLength,

        	UPPER(CONCAT (btl.Title, \" \", ltl.Title, \" \", dtl.Title, \" \", kwd.Keyword, \" \", unt.Description)) AS ImageAlt,

        	# Image URL
        	CONCAT (\"http://elcellonline.com/atg/\", lnp.LineupLabel, \"/\", dsn.DesignLabel, \"/\", upc.ProductCode, \"-\", upc.ColorCode, \"-\", unt.UnitLabel, \"-\") AS ImageURL,

        	# Other required details
        	unt.Description AS UnitDescription,
        	unt.UnitBrandModel AS UnitBrandModel,
        	btl.Title AS BrandName,
        	prc.Price,
        	dsc.Description,
        	dsc.Features,
        	ugs.WeightLbs,
        	ugp.StaticUnitID,
        	ugp.GroupMiniCompatibility,
        	mun.UnitLabel AS StaticUnitLabel,
            sun.UnitLabel AS MainUnitLabel,
            bnd.Label AS BrandLabel,

        	REPLACE(REPLACE(kwd.Keyword, \" for\", \"\"), \" FOR\", \"\") AS `Type`,

        	# VariantGroupID (MVL Label but without dashes e.g. HCCR000001) # Scrpt checked and generated
        	# Material (Hard-Shell Polycarbonate Material) # Database changes
        	# Barcode # Script query

        	upc.ProductColorID,
        	upc.ProductCode,
            upc.ColorCode,
            unt.UnitLabel,
        	ugp.GroupID,
            unt.UnitID,
            dsn.DesignID,
        	lnp.LineupID,
            lnp.LineupLabel,
            dsn.DesignLabel,
        	unt.UnitDisplayCategoryID,
        	lbr.BrandID,
        	isp.ItemSpecificsValue AS `Material`,

        	CONCAT(REPLACE(CONCAT(\"H\", upc.ProductCode, upc.ColorCode, \"-\"), \"HHCCR-\" , \"HC-\"), unt.UnitLabel) AS ProductUnit,
        	dtl.Title


        # Availability, Lineups, Designs
        FROM headcase.tblDesignProductAvailability AS dpa
        LEFT JOIN headcase.tblDesigns AS dsn ON (dsn.DesignID = dpa.DesignID)
        LEFT JOIN headcase.tblLineups AS lnp ON (lnp.LineupID = dsn.LineupID)

        # Titles - Brand
        LEFT JOIN cfxb2b_db.lineups_brand AS lbr ON (lbr.LineupID = lnp.LineupID)
        LEFT JOIN cfxb2b_db.brands AS bnd ON (bnd.BrandID = lbr.BrandID)
        LEFT JOIN (
        	SELECT * FROM (
        		SELECT * FROM cfxb2b_db.brand_titles
        		WHERE LanguageID = 1
        		ORDER BY Length(Title) DESC
        	) AS tmp_brand_titles
        	GROUP BY BrandID
        ) AS btl ON (btl.BrandID = lbr.BrandID)

        # Titles - Lineup
        LEFT JOIN (
        	SELECT * FROM (
        		SELECT * FROM cfxb2b_db.lineup_titles
        		WHERE LineupID IN (
        			SELECT LineupID
        			FROM headcase.tblLineups
        			WHERE LineupLabel IN ({{LINEUP_CODES}})
        			AND LineupStatus = 1
        		)
        		AND LanguageID = 1
        	) AS tmp_lineup_titles
        	GROUP BY LineupID
        ) AS ltl ON (ltl.LineupID = lnp.LineupID)

        # Titles - Design
        LEFT JOIN (
        	SELECT * FROM (
        		SELECT * FROM cfxb2b_db.design_titles
        		WHERE DesignID IN (
        			SELECT DesignID
        			FROM headcase.tblDesigns
        			WHERE LineupID IN (
        				SELECT LineupID
        				FROM headcase.tblLineups
        				WHERE LineupLabel IN ({{LINEUP_CODES}})
        				AND LineupStatus = 1
        			)
        			AND DesignStatus = 1
        		)
        		AND LanguageID = 1
        		ORDER BY Length(Title) DESC
        	) AS tmp_design_titles
        	GROUP BY DesignID
        ) AS dtl ON (dtl.DesignID = dsn.DesignID)

        # Products, Units, Groupings
        LEFT JOIN cfxb2b_db.uv_product_colors AS upc ON (upc.ProductColorID = dpa.ProductColorID)
        LEFT JOIN cfxb2b_db.unit_groups AS ugp ON (ugp.ProductColorID = upc.ProductColorID)
        LEFT JOIN cfxb2b_db.unit_groupings AS ugs ON (ugs.GroupID = ugp.GroupID)
        LEFT JOIN cfxb2b_db.units AS unt ON (unt.UnitID = ugs.UnitID)
        LEFT JOIN cfxb2b_db.units AS mun ON (mun.UnitID = ugp.StaticUnitID)
        LEFT JOIN cfxb2b_db.units AS sun ON (sun.UnitID = ugp.MainUnitID)

        # Item Specifics
        LEFT JOIN (
        	SELECT *
        	FROM cfxb2b_db.item_specifics
        	WHERE ItemSpecificsField = 'Material'
        	AND CountryID = 3
        	AND BrandID = 2
        ) AS isp ON (
        	isp.ProductColorID = upc.ProductColorID
        )

        # Pricing
        LEFT JOIN cfxb2b_db.prices_all AS prc ON (
        	prc.BrandID = bnd.BrandID
        	AND prc.UnitDisplayCategoryID = unt.UnitDisplayCategoryID
        	AND prc.ProductColorID = dpa.ProductColorID
        	AND prc.MarketplaceID = 1
        	AND prc.CurrencyID = 4
        	AND prc.IsCoupleCase = 0
        	AND prc.IsDigitalBlankJig = 0
        	AND prc.IsSpecialPrint = 0
        	AND prc.AccountID = 0
        )

        # Titles - Keyword
        LEFT JOIN (
        	SELECT *
        	FROM (
        		SELECT *
        		FROM cfxb2b_db.keywords
        		WHERE LanguageID = 1
        		AND ProductColorID IN (
        			SELECT ProductColorID
        			FROM cfxb2b_db.uv_product_colors
        			WHERE ProductCode IN ({{PRODUCT_CODES}})
        		)
        		ORDER BY Length(Keyword) DESC
        	) AS temp_keywords
        	GROUP BY ProductColorID
        ) AS kwd ON (kwd.ProductColorID = upc.ProductColorID)

        # Titles - variation
        LEFT JOIN (
        	SELECT *
        	FROM cfxb2b_db.unit_variation_titles
        	WHERE LanguageID = 1
        	GROUP BY GroupID
        ) AS vtl ON (vtl.GroupID = ugp.GroupID)

        # Description
        LEFT JOIN (
        	SELECT *
        	FROM description_template_content
        	WHERE LanguageID = 2
        ) AS dsc ON (dsc.ProductColorID = dpa.ProductColorID AND dsc.BrandID = lbr.BrandID)


        # Conditions

        WHERE dpa.ProductColorID IN (
        	SELECT ProductColorID
        	FROM cfxb2b_db.uv_product_colors
        	WHERE ProductCode IN ({{PRODUCT_CODES}})
        )
        AND ( # Exclude display category 5 units whose brands does not support its packaging
        	(unt.UnitDisplayCategoryID = 5 AND bnd.HasMaxSizePackaging = 1) OR
        	unt.UnitDisplayCategoryID != 5
        )
        AND ((lbr.BrandID != 2 AND dpa.IsApproved = 1) OR (lbr.BrandID = 2 AND dpa.IsApproved IN (1, 0)))
        AND lnp.LineupID IN (
        	SELECT LineupID
        	FROM headcase.tblLineups
        	WHERE LineupLabel IN ({{LINEUP_CODES}})
        	AND LineupStatus = 1
        )
        AND ugs.UnitStatusiD = 1
        AND dsn.DesignStatus = 1
        AND dsn.IsFloating = 0
        AND lnp.LineupStatus = 1
        AND ugs.WeightLbs IS NOT NULL

        AND unt.UnitLabel IN ({{UNIT_CODES}})

        # CUSTOM CONDITIONS
        AND unt.UnitBrandID != 16 # Remove Nokia (Duplicate Microsoft)
        AND CONCAT(lnp.LineupLabel, '-', dsn.DesignLabel) != 'TMIX-OMBRE' # Excluded design from TMIX (Too many custom complaints)
        AND CONCAT(upc.ProductCode, '-', ugp.GroupingCode) != 'HY-IPHSAM' # Excluded HY group containing duplicate units (IPHSAM -> IPH and SAM)

        ORDER BY ugp.GroupingCode, unt.UnitLabel, LineupLabel, DesignLabel";

    const SKU_CODE_QUERY = "SELECT *
        FROM `stapler`.`sku_code`
        WHERE `Sku` = '{{SKU}}'
        LIMIT 1;";

    const SKU_CODE_INSERT = "INSERT INTO `stapler`.`sku_code`
        (`Sku`, `SkuCode`)
        VALUES ('{{SKU}}', '{{SKU_CODE}}');";

    const SKU_ASIN_QUERY = "SELECT *
        FROM `amazon`.`amazon_table_counts`
        WHERE `CustomLabel` = '{{SKU}}'
        LIMIT 1;";

    const SKU_EAN_QUERY = "SELECT *
        FROM `elcell_co_uk_barcode`.`t_gtin`
        WHERE `f_code` = '{{SKU}}'
        LIMIT 1;";

    static $FILE_DEFAULT_VALUES = array (
        'Dropship',
        'Cell Phone Cases Items (ItemFolder-4245602)',
        'Rushik Mehta',
        'Kristen Myers',
        '207191',
        '{{SKU_CODE}}', // Max 15 Chars = dechex(ProductColorId) _ dechex(UnitId) _ dechex(DesignId)
        '{{ITEM_TITLE}}', // MAX 150 Characters
        '{{SKU}}', // Max 15 Chars = dechex(ProductColorId) _ dechex(UnitId) _ dechex(DesignId)
        '{{BRAND_NAME}}',
        '{{DESCRIPTION}}', // Max 30 Chars = Shortened title, brand and phone model
        '{{EAN}}',
        '{{PO_COST}}', // Fee + Shipping
        'Prepaid',
        '{{PO_COST_FREIGHT}}',
        '{{SELLING_PRICE}}', // Different from eBay / Amazon
        '16: Vendor\'s Supplied List Price',
        'EA : Each',
        '1',
        'US : UNITED STATES',
        '32819',
        'Ecell Global Inc',
        '{{LENGTH}}',
        '{{WIDTH}}',
        '{{HEIGHT}}',
        '{{WEIGHT}}',
        '{{AMAZON_ASIN}}',
        'N', 'N', 'N', 'N', 'N', 'N', 'N', 'N', 'N', 'N',
        '{{SHORT_DESCRIPTION}}',
        '{{EXTENDED_DESCRIPTION}}',
        '{{IMAGE_URL}}',
        '{{PRODUCT_CODE}}',
        '{{COLOR_CODE}}',
        '{{MAIN_UNIT_CODE}}',
        '{{STATIC_UNIT_CODE}}',
        '{{BRAND_LABEL}}',
        '{{LINEUP_LABEL}}',
        '{{DESIGN_LABEL}}',
        '{{UNIT_LABEL}}',
        '{{FEATURES}}',
    );

}
