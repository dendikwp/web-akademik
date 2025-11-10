<?php

namespace App\Controllers;

use Slim\Views\Twig;
use PDO;
use Slim\Flash\Messages;

class AkreditasiController
{
    private $view;
    private $db;
    private $flash;


    public function __construct(Twig $view, PDO $db, Messages $flash)
    {
        $this->view = $view;
        $this->db = $db;
        $this->flash = $flash;
    }

    public function lpAkreditasi($request, $response, $args)
    {
        $filterProdi = $_GET["xcode"] ?? null;
        $sql = "SELECT nama_jurusan,id_jurusan,id_fakultas FROM jurusan ORDER BY id_jurusan ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $resMenu = array();

        while ($result = $stmt->fetch()) {
            $idProdi = $result['id_jurusan'];
            $idFakultas = $result['id_fakultas'];
            // $sqlProdi = "SELECT nama_jurusan, id_fakultas FROM jurusan WHERE id_jurusan = '$idProdi'";
            // $stmtProdi = $this->db->prepare($sqlProdi);
            // $stmtProdi->execute();
            // $resultProdi = $stmtProdi->fetch();
            // $idFakultas = $resultProdi['id_fakultas'] ?? "3";

            $sqlFakultas = "SELECT namapanjang_fakultas FROM fakultas WHERE id_fakultas = '$idFakultas'";
            $stmtFakultas = $this->db->prepare($sqlFakultas);
            $stmtFakultas->execute();
            $resultFakultas = $stmtFakultas->fetch();

            $menu['nama_fakultas'] = $resultFakultas['namapanjang_fakultas'];
            $menu['nama_jurusan'] =  $result['nama_jurusan'];
            $enkripsiId = $this->encrypt($idProdi);
            $menu['kode'] =  $enkripsiId;
            array_push($resMenu, $menu);
        }

        $s2Data = [
            "nama_fakultas" => "PASCASARJANA",
            "nama_jurusan" => "Magister Manajemen",
            "kode" => $this->encrypt(6)
        ];

        $institut = [
            "nama_fakultas" => "AKREDITASI KAMPUS",
            "nama_jurusan" => "Institut Asia Malang",
            "kode" => $this->encrypt(7)
        ];


        array_push($resMenu, $s2Data, $institut);

        $resList = array();
        $dekripsiId = "";

        if ($filterProdi) {
            $dekripsiId = $this->decrypt($filterProdi);
            $sqlList = "SELECT grade,tanggal_berlaku,tanggal_berakhir,nama_file,files FROM akademik_akreditasi WHERE prodi = '$dekripsiId' AND hidden = 1";
            $stmtList = $this->db->prepare($sqlList);
            $stmtList->execute();

            while ($resultList = $stmtList->fetch()) {
                $akreditasi['grade'] =  $resultList['grade'];
                $akreditasi['tanggal_berlaku'] =  date('d F Y', strtotime($resultList['tanggal_berlaku']));
                $akreditasi['tanggal_berakhir'] = date('d F Y', strtotime($resultList['tanggal_berakhir']));
                $akreditasi['nama_file'] = $resultList['nama_file'];
                $akreditasi['files'] = $resultList['files'];
                array_push($resList, $akreditasi);
            }

            $getNamaProdi = "SELECT nama_jurusan FROM jurusan WHERE id_jurusan = '$dekripsiId'";
            $stmtGetProdi = $this->db->prepare($getNamaProdi);
            $stmtGetProdi->execute();
            $resultNamaProdi = $stmtGetProdi->fetch();
        }

        $menuAkreditasi = $this->groupByFakultasLogic($resMenu);
        $data = [
            "menu" => $menuAkreditasi,
            "akreditasi" => [
                "prodi" => $dekripsiId == 6 ? "Magister Manajemen" : ($dekripsiId == 7 ? "Institut Asia Malang" : ($resultNamaProdi["nama_jurusan"] ?? "")),
                "list" => $resList
            ]
        ];

        return $this->view->render($response, 'akreditasi.html', ["data" => $data]);
    }

    public function adminAkreditasi($request, $response, $args)
    {
        $idProdiFilter = $_GET['prodi'];
        $sql = "SELECT * FROM akademik_akreditasi WHERE prodi = '$idProdiFilter'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $res = array();

        $sql_jurusan = "SELECT * FROM jurusan";
        $stmt_jurusan = $this->db->prepare($sql_jurusan);
        $stmt_jurusan->execute();
        $resJurusan = array();

        while ($result_jurusan = $stmt_jurusan->fetch()) {
            $jurusan['id'] = $result_jurusan['id_jurusan'];
            $jurusan['nama_jurusan'] = $result_jurusan['nama_jurusan'];
            array_push($resJurusan, $jurusan);
        }

        while ($result = $stmt->fetch()) {
            $idProdi = $result['prodi'];
            $sqlProdi = "SELECT nama_jurusan FROM jurusan WHERE id_jurusan = '$idProdi'";
            $stmtProdi = $this->db->prepare($sqlProdi);
            $stmtProdi->execute();
            $resultProdi = $stmtProdi->fetch();

            $akreditasi['id'] = $result['id_akre'];
            $akreditasi['prodi'] = $idProdi;
            $akreditasi['nama_jurusan'] =  $idProdi == 6 ? "Magister Manajemen" : ($idProdi == 7 ? "Institut Asia Malang" : $resultProdi['nama_jurusan']);
            $akreditasi['grade'] = $result['grade'];
            $akreditasi['tanggal_berlaku'] = $result['tanggal_berlaku'];
            $akreditasi['tanggal_berakhir'] = $result['tanggal_berakhir'];
            $akreditasi['nama_file'] = $result['nama_file'];
            $akreditasi['files'] = $result['files'];
            $akreditasi['hidden'] = $result['hidden'];

            array_push($res, $akreditasi);
        }
        $messages = $this->flash->getMessages();

        $dataArr = [
            "akreditasiData" => $res,
            "messages" => $messages['alert'][0] ?? "",
            "prodiData" => $resJurusan,
            "filterProdi" => $idProdiFilter
        ];

        return $this->view->render($response, '/admin/akreditasi_prodi.html', $dataArr);
    }

    public function addAkreditasi($request, $response, $args)
    {
        $idProdiFilter = $_GET['prodi'];
        $targetDir = "uploads/akreditasi/";

        $data = $request->getParsedBody();
        $namafiles = $data['nama_file'];
        $file = $_FILES["files"];
        $prodi = $data["prodi"];
        $grade = $data["grade"];
        $tanggal_berlaku = $data["tanggal_berlaku"];
        $tanggal_berakhir = $data["tanggal_berakhir"];

        $originalFileName = basename($file["name"]);
        $fileType = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));

        $allowedExtensions = array("pdf", "jpg", "jpeg", "png", "gif", "rar", "zip");

        if (in_array($fileType, $allowedExtensions)) {
            $randomFileName = uniqid() . '.' . $fileType;
            $targetPath = $targetDir . $randomFileName;

            if (move_uploaded_file($file["tmp_name"], $targetPath)) {
                $sql = "INSERT INTO akademik_akreditasi (prodi,grade,tanggal_berlaku,tanggal_berakhir,nama_file, files) VALUES ('$prodi','$grade','$tanggal_berlaku','$tanggal_berakhir','$namafiles', '$randomFileName')";
                $stmt = $this->db->prepare($sql);
                $stmt->execute();

                $this->flash->addMessage('alert', 'Horeee! Data berhasil ditambahkan.');
                return $response->withStatus(200)->withHeader('Location', '/akreditasi-prodi?prodi=' . $idProdiFilter);
            } else {
                $this->flash->addMessage('alert', $originalFileName);
                return $response->withStatus(200)->withHeader('Location', '/akreditasi-prodi?prodi=' . $idProdiFilter);
            }
        } else {
            $this->flash->addMessage('alert', 'Wahh gagal tambah nih! Dokumen harus beruda pdf file atau gambar.');
            return $response->withStatus(200)->withHeader('Location', '/akreditasi-prodi?prodi=' . $idProdiFilter);
        }
    }

    public function updateAkreditasi($request, $response, $args)
    {
        $idProdiFilter = $_GET['prodi'];
        $targetDir = "uploads/akreditasi/";

        $id = $_GET['id'];
        $data = $request->getParsedBody();
        $namafiles = $data['nama_file'];
        $file = $_FILES["files"];
        $prodi = $data["prodi"];
        $grade = $data["grade"];
        $tanggal_berlaku = $data["tanggal_berlaku"];
        $tanggal_berakhir = $data["tanggal_berakhir"];


        $originalFileName = basename($file["name"]);
        $fileType = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));

        $allowedExtensions = array("pdf", "jpg", "jpeg", "png", "gif");

        if ($file["name"] != null || $file["name"] != "") {
            if (in_array($fileType, $allowedExtensions)) {
                $randomFileName = uniqid() . '.' . $fileType;
                $targetPath = $targetDir . $randomFileName;

                if (move_uploaded_file($file["tmp_name"], $targetPath)) {
                    // Hapus file lama jika ada
                    $sqlSelect = "SELECT files FROM akademik_akreditasi WHERE id_akre = '$id'";
                    $stmtSelect = $this->db->prepare($sqlSelect);
                    $stmtSelect->execute();

                    if ($oldFile = $stmtSelect->fetchColumn()) {
                        $filePath = "uploads/akreditasi/$oldFile";

                        if (file_exists($filePath)) {
                            unlink($filePath);
                        }
                    }

                    $sqlUpdate = "UPDATE akademik_akreditasi SET prodi='$prodi',grade='$grade',tanggal_berlaku='$tanggal_berlaku',tanggal_berakhir='$tanggal_berakhir',nama_file = '$namafiles', files = '$randomFileName' WHERE id_akre = '$id'";
                    $stmtUpdate = $this->db->prepare($sqlUpdate);
                    $stmtUpdate->execute();

                    $this->flash->addMessage('alert', 'Data berhasil diperbarui.');
                    return $response->withStatus(200)->withHeader('Location', '/akreditasi-prodi?prodi=' . $idProdiFilter);
                } else {
                    $this->flash->addMessage('alert', 'Data gagal diperbarui.');
                    return $response->withStatus(200)->withHeader('Location', '/akreditasi-prodi?prodi=' . $idProdiFilter);
                }
            } else {
                $this->flash->addMessage('alert', 'Dokumen harus berupa pdf file atau gambar.');
                return $response->withStatus(200)->withHeader('Location', '/akreditasi-prodi?prodi=' . $idProdiFilter);
            }
        } else {
            $sqlUpdate2 = "UPDATE akademik_akreditasi SET prodi='$prodi',grade='$grade',tanggal_berlaku='$tanggal_berlaku',tanggal_berakhir='$tanggal_berakhir',nama_file = '$namafiles' WHERE id_akre = '$id'";
            $stmtUpdate2 = $this->db->prepare($sqlUpdate2);
            $stmtUpdate2->execute();

            $this->flash->addMessage('alert', 'Data berhasil diperbarui.');
            return $response->withStatus(200)->withHeader('Location', '/akreditasi-prodi?prodi=' . $idProdiFilter);
        }
    }

    public function hiddenAkreditasi($request, $response)
    {
        $id = $_GET['id'];
        $hidden = $_GET['sts'];
        $idProdiFilter = $_GET['prodi'];

        $sql = "UPDATE akademik_akreditasi SET hidden = '$hidden' WHERE id_akre = '$id'";
        $stmt = $this->db->prepare($sql);
        $success = $stmt->execute();

        if ($success) {
            $this->flash->addMessage('alert', 'Sudah! Data berhasil diubah.');
            return $response->withStatus(200)->withHeader('Location', '/akreditasi-prodi?prodi=' . $idProdiFilter);
        }
    }

    public function deleteAkreditasi($request, $response, $args)
    {
        $id = $_GET['id'];
        $idProdiFilter = $_GET['prodi'];

        $sqlSelect = "SELECT files FROM akademik_akreditasi WHERE id_akre = '$id'";
        $stmtSelect = $this->db->prepare($sqlSelect);
        $stmtSelect->execute();
        $result = $stmtSelect->fetch();

        if ($result) {
            $fileName = $result['files'];

            $filePath = "uploads/akreditasi/$fileName";
            if (file_exists($filePath)) {
                unlink($filePath);
            }

            $sqlDelete = "DELETE FROM akademik_akreditasi WHERE id_akre = '$id'";
            $stmtDelete = $this->db->prepare($sqlDelete);

            if ($stmtDelete->execute()) {
                $this->flash->addMessage('alert', 'Horeee! Data berhasil dihapus.');
                return $response->withStatus(200)->withHeader('Location', '/akreditasi-prodi?prodi=' . $idProdiFilter);
            }
        }
    }

    private function groupByFakultasLogic($data)
    {
        $result = [];

        foreach ($data as $entry) {
            $fakultas = $entry["nama_fakultas"];
            $prodi = $entry["nama_jurusan"];
            $kode = $entry["kode"];

            if (!isset($result[$fakultas])) {
                $result[$fakultas] = ["fakultas" => $fakultas, "list_prodi" => []];
            }

            $prodiExists = false;
            foreach ($result[$fakultas]["list_prodi"] as &$prodiEntry) {
                if ($prodiEntry["prodi"] === $prodi) {
                    $prodiExists = true;
                    break;
                }
            }

            if (!$prodiExists) {
                $result[$fakultas]["list_prodi"][] = [
                    "prodi" => $prodi,
                    "kode" => $kode
                ];
            }
        }

        return array_values($result);
    }

    private function encrypt($string)
    {
        $ciphering = "AES-128-CTR";
        $options = 0;
        $encryption_iv = '1234567891011121';
        $encryption_key = "W3docs";

        $encryption = openssl_encrypt($string, $ciphering, $encryption_key, $options, $encryption_iv);

        return $encryption;
    }

    private function decrypt($string)
    {
        $ciphering = "AES-128-CTR";
        $options = 0;
        $decryption_iv = '1234567891011121';
        $decryption_key = "W3docs";

        $decryption = openssl_decrypt($string, $ciphering, $decryption_key, $options, $decryption_iv);

        return $decryption;
    }
}
