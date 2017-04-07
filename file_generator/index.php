<?php

require_once('bootstrap.php');

if (!isset($argv[1]) || !isset($argv[2]))
    exit ("Missing arguments to generate: ProductCodes, BrandLabel ");

$brand_label = $argv[2];
$products = explode(',', $argv[1]);

/* ------------ DONE
TWDFICH,TWDGORE,TWDSILH,TWDWALK,TWDWACH,TWDDOEX,TWDLOGO,TWDTYPO,TWDS6DD,TWDDISIL,TWDS6GR,TWDS6KEY,TWDS6MI,TWDS6RG,TWDQUOT,TWDS6JES,TWDS6NEG,TWDS7FIL,TWDVART
GTHMOTT,GTKYART,GTCHAPO,GTDDSIG,GTGOSIG,GTVMORG,GTSGFLA,GTS6FAC,GTS6FAC2,GTS6HODR,GTS6CQU,GTS6BBAST,GTS6VAR
MSTRGAN,MSTRSLO,MSTRVAN,MSTRARA,MSTRAMB,MSTRAMB2,MSTRAFL,MSTRAFL2,MSTRBLA,MSTRBLA2,MSTRFRE,MSTRHDA,MSTRHAK,MSTRGHA,MSTRAME,MSTRAVA,MSTRBFL,MSTRBFL2,MSTRBFL3,MSTRPCO,MSTRPCO2,MSTRSST,MSTRSST2,MSTRCGO,MSTRFGL,MSTRHEC,MSTRHQU,MSTRHQU2,MSTRLHE,MSTRMLI,MSTRFCH,MSTRFGS,MSTRFPA,MSTRGEL,MSTRGEL2,MSTRLQU,MSTRMAC,MSTRMAN,MSTRMCL,MSTRCG1,MSTRCG2,MSTRGLI,MSTRML2,MSTRGEM,MSTRHME,MSTRFLW,MSTRFLW2,MSTRPCC,MSTRPCR,MSTRAGE,MSTRFST,MSTRPSE,MSTRTPE,MSTRTPE2,MSTRART
*/

/* --------------- PENDING
LFCLVBRD,LFCSHRT,LFCREDM,LFC5X,LFCCRE2,LFCYNWA,LFCTIA,LFCCRE1,LFCNEW,LFCCUSTOM,LFCCREST3,LFCCRYN,LFCKLOPPQ,LFCKLPICO,LFCCUSTOMT,LFCCREST,LFCSHIELD,LFCCRHOME
ASDARHT,ASDRAFR,ASFAIRI,ASGOTHC,ASMYTCR,ASORSKU,ASTRIBL,ASWOLVS,ASYULE,ASANGEL,ASDRAGO,ASFIRTR,ASMOTIF,ASOWLS,ASMERM,ASLIFBL,ASDRAGO2,ASONLY,ASREAP,ASUNIC,ASADRAG,ASVARS
BVJBKEY,BVJBBNW,BVJBJM,BVJBTM,BVJBKC
EMOJFLP,EMOJFOO,EMOJSAS,EMOJFPA,EMOJMSE,EMOJPAT,EMOJPGR,EMOJSMI,EMOJSPE,EMOJSBU,EMOJASSO,EMOJGRAD,EMOJSOLO,EMOJEAST,EMOJFLAT,EMOJHALL,EMOJILOV,EMOJOKTO,EMOJSPAC,EMOJCPA,EMOJFSU,EMOJHSU,EMOJPSA,EMOJUCH,EMOJWPA,EMOJWQU
*/

$product_units = array(
    'HC' => "'IPH5', 'IPH5C', 'IPH6', 'IPH6P', 'IPH7', 'IPH7P'",
    'TP' => "'IPH5', 'IPH5C', 'IPH6', 'IPH6P', 'IPH7', 'IPH7P'",
    'LB' => "'IPADMINI', 'IPADAIR'"
);

$result = Database::Query(
    "SELECT LineupLabel FROM headcase.tblLineups
    WHERE LineupID IN (
    	SELECT LineupID
        FROM cfxb2b_db.lineups_brand
        WHERE BrandID IN (
    		SELECT BrandID
            FROM cfxb2b_db.brands
            WHERE Label = '$brand_label'
    	)
    )"
);

$lineups = array();
foreach($result->Items as $item)
    $lineups[] = $item->LineupLabel;
$lineups = "'" . implode("','", $lineups) . "'";

foreach ($products as $product)
{
    $values = array(
        'LINEUP_CODES' => $lineups,
        'PRODUCT_CODES' => "'{$product}'",
        'UNIT_CODES' => $product_units[$product]
    );

    \staples\Generator::$Name = "{$product}_{$brand_label}";

    $sql = \staples\Generator::ParsePlaceholders(Vars::ITEMS_QUERY, $values);
    $result = Database::Query($sql);
    $ctr = 0;

    // Get All ASINS

    $labels = array();
    foreach ($result->Items as $item)
        $labels[] = $item->CustomLabel;

    $done = false;
    $limit = 500000;
    $offset = 0;

    while (!$done) {

        $asin_query = "SELECT ItemID, CustomLabel FROM amazon.amazon_table_counts WHERE CustomLabel LIKE '%-%-$brand_label%-%' LIMIT $offset, $limit";

        echo "Running query offset $offset and limit $limit" . PHP_EOL;
        $result_asins = DatabaseAmazon::Query($asin_query);

        if ($result_asins->RowCount < $limit)
            $done = true;

        foreach($result_asins->Items as $item)
            Vars::$ASIN_CACHE[$item->CustomLabel] = $item->ItemID;

        $offset += $limit;
    }

    // End: Get All ASINS

    $file_handle = fopen('../' . \staples\Generator::$Name . '.csv', 'w');
    foreach ($result->Items as $item) {

        try {

            echo PHP_EOL . ($ctr + 1) . ' - ' . $item->CustomLabel . PHP_EOL;

            $record = \staples\Generator::SetRecord($item);

        } catch (Exception $e) {
            \staples\Generator::ErrorLog($e->getMessage());
            continue;
        }

        fwrite ($file_handle, \staples\Generator::CleanRecord($record));
        $ctr++;

        if ($ctr >= 5000)
            break;
    }
    fclose($file_handle);
}

echo PHP_EOL . 'Finished Generation' . PHP_EOL;
