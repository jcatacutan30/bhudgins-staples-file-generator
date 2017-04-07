<?php

namespace staples;

class DatabaseAmazon
{
    public static $Connection = null;

    public static function Connect()
    {
        try {
            echo "Establishing database connection...";
            self::$Connection = new PDO(
                'mysql:host=192.168.20.182;dbname=amazon',
                'elcell', 'elcell123$%^',
                array(
                    PDO::ATTR_PERSISTENT => true,
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ
                )
            );
            echo "Connected\r\n";
        } catch (Exception $e) {
            exit ("Error\r\n" . $e->getMessage());
        }
    }

    public static function Query($sql, $params = null, $return = true, $exec_values = null)
    {
        if (self::$Connection == null)
            self::Connect();

        $statement = self::$Connection->prepare($sql);

        try
        {
            if ($params != null) {
                foreach ($params as $key => &$value)
                    $statement->bindParam(':'.$key, $value);
            }

            if (count($exec_values) > 0)
                $statement->execute($exec_values);
            else
                $statement->execute();
        }
        catch (Exception $e) {
            echo "Query Error" . PHP_EOL;
            echo $sql . PHP_EOL . PHP_EOL;

            if ($params != null) {
                var_dump($params);
                echo PHP_EOL . PHP_EOL;
            }

            if ($exec_values != null and count($exec_values) > 0) {
                var_dump($exec_values);
                echo PHP_EOL . PHP_EOL;
            }

            echo $e->getMessage() . PHP_EOL;
            throw $e;
        }

        if (!$return) {
            $statement->closeCursor();
            $statement = null;
            return;
        }

        $result = (object) array(
            'Items' => $statement->fetchAll(),
            'RowCount' => $statement->rowCount()
        );

        $statement->closeCursor();
        $statement = null;
        return $result;
    }
}
