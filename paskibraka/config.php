<?php
class Database
{
   	private $db = null;
    private $servername = "sql200.infinityfree.com";
    private $username = "if0_43717656";
    private $password = "9EXHPDk4Ia6";
    private $dbname = "if0_43717656_paskibraka";
    private $port = "3306";


    public function __construct()
    {
        try {
            $dsn = "mysql:host={$this->servername};dbname={$this->dbname};charset=utf8mb4";
            if ($this->port !== "") {
                $dsn = "mysql:host={$this->servername};port={$this->port};dbname={$this->dbname};charset=utf8mb4";
            }

            $this->db = new PDO($dsn, $this->username, $this->password);
            $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            die("Koneksi database gagal: " . $e->getMessage());
        }
    }

    private function buildCondition($where, $separator = " AND ")
    {
        $parts = [];
        $params = [];
        foreach ($where as $key => $value) {
            $parts[] = "$key = ?";
            $params[] = $value;
        }
        return [implode($separator, $parts), $params];
    }

    public function show($tabel)
    {
        $query = $this->db->prepare("SELECT * FROM $tabel");
        $query->execute();
        return $query->fetchAll();
    }

    public function getWhere($tabel, $where)
    {
        [$condition, $params] = $this->buildCondition($where);
        $query = $this->db->prepare("SELECT * FROM $tabel WHERE $condition");
        $query->execute($params);
        return $query->fetchAll();
    }

    public function get($tabel, $where)
    {
        [$condition, $params] = $this->buildCondition($where);
        $query = $this->db->prepare("SELECT * FROM $tabel WHERE $condition LIMIT 1");
        $query->execute($params);
        return $query->fetch();
    }

    public function countWhere($tabel, $where)
    {
        [$condition, $params] = $this->buildCondition($where);
        $query = $this->db->prepare("SELECT * FROM $tabel WHERE $condition");
        $query->execute($params);
        return $query->rowCount();
    }

    public function del($tabel, $where)
    {
        [$condition, $params] = $this->buildCondition($where);
        $query = $this->db->prepare("DELETE FROM $tabel WHERE $condition");
        $query->execute($params);
        return $query->rowCount();
    }

    public function insert($tabel, $data = [])
    {
        try {
            $kolom = implode(',', array_keys($data));
            $tanda = implode(',', array_fill(0, count($data), '?'));
            $query = "INSERT INTO $tabel ($kolom) VALUES ($tanda)";
            $statement = $this->db->prepare($query);
            $statement->execute(array_values($data));
            return 1;
        } catch (PDOException $e) {
            return 0;
        }
    }

    public function save($tabel, $setvals = [], $condition = [])
    {
        try {
            [$setExp, $setParams] = $this->buildCondition($setvals, ", ");
            [$setCondition, $condParams] = $this->buildCondition($condition);
            $stmt = $this->db->prepare("UPDATE $tabel SET $setExp WHERE $setCondition");
            $stmt->execute(array_merge($setParams, $condParams));
            return 1;
        } catch (Exception $e) {
            return 0;
        }
    }

    public function sql($sql)
    {
        $query = $this->db->prepare($sql);
        $query->execute();
        return $query->fetchAll();
    }

    public function fetchOne($sql, $params = [])
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function queryAll($sql, $params = [])
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function select($sql, $params = [])
    {
        return $this->queryAll($sql, $params);
    }
}
?>
