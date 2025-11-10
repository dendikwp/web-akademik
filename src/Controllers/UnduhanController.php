<?php

namespace App\Controllers;

use Slim\Views\Twig;
use PDO;
use Slim\Flash\Messages;

class UnduhanController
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

    public function adminUnduhan($request, $response, $args)
    {
        $sql = "SELECT * FROM akademik_unduhan";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $res = array();

        while ($result = $stmt->fetch()) {
            $unduhan['id'] = $result['id_unduhan'];
            $unduhan['nama_file'] = $result['nama_file'];
            $unduhan['files'] = $result['files'];
            array_push($res, $unduhan);
        }
        $messages = $this->flash->getMessages();

        $dataArr = [
            "unduhanData" => $res,
            "messages" => $messages['alert'][0] ?? ""
        ];

        return $this->view->render($response, '/admin/unduhan.html', $dataArr);
    }

    public function addUnduhan($request, $response, $args)
    {
        $targetDir = "uploads/unduhan/";

        $data = $request->getParsedBody();
        $namafiles = $data['nama_file'];
        $file = $_FILES["files"];

        $originalFileName = basename($file["name"]);
        $fileType = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));

        $allowedExtensions = array("pdf", "jpg", "jpeg", "png", "gif", "zip", "rar");

        if (in_array($fileType, $allowedExtensions)) {
            $randomFileName = uniqid() . '.' . $fileType;
            $targetPath = $targetDir . $randomFileName;

            if (move_uploaded_file($file["tmp_name"], $targetPath)) {
                $sql = "INSERT INTO akademik_unduhan (nama_file, files) VALUES ('$namafiles', '$randomFileName')";
                $stmt = $this->db->prepare($sql);
                $stmt->execute();

                $this->flash->addMessage('alert', 'Horeee! Data berhasil ditambahkan.');
                return $response->withStatus(200)->withHeader('Location', '/unduhan');
            } else {
                $this->flash->addMessage('alert', 'Waduh! Dokumen gagal ditambahkan.');
                return $response->withStatus(200)->withHeader('Location', '/unduhan');
            }
        } else {
            $this->flash->addMessage('alert', 'Wahh gagal tambah nih! Dokumen harus beruda pdf file atau gambar.');
            return $response->withStatus(200)->withHeader('Location', '/unduhan');
        }
    }

    public function updateUnduhan($request, $response)
    {
        $targetDir = "uploads/unduhan/";

        $id = $_GET['id'];
        $data = $request->getParsedBody();
        $namafiles = $data['nama_file'];
        $file = $_FILES["files"];

        $originalFileName = basename($file["name"]);
        $fileType = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));

        $allowedExtensions = array("pdf", "jpg", "jpeg", "png", "gif");

        if ($file["name"] != null || $file["name"] != "") {
            if (in_array($fileType, $allowedExtensions)) {
                $randomFileName = uniqid() . '.' . $fileType;
                $targetPath = $targetDir . $randomFileName;

                if (move_uploaded_file($file["tmp_name"], $targetPath)) {
                    // Hapus file lama jika ada
                    $sqlSelect = "SELECT files FROM akademik_unduhan WHERE id_unduhan = '$id'";
                    $stmtSelect = $this->db->prepare($sqlSelect);
                    $stmtSelect->execute();

                    if ($oldFile = $stmtSelect->fetchColumn()) {
                        $filePath = "uploads/unduhan/$oldFile";

                        if (file_exists($filePath)) {
                            unlink($filePath);
                        }
                    }

                    $sqlUpdate = "UPDATE akademik_unduhan SET nama_file = '$namafiles', files = '$randomFileName' WHERE id_unduhan = '$id'";
                    $stmtUpdate = $this->db->prepare($sqlUpdate);
                    $stmtUpdate->execute();

                    $this->flash->addMessage('alert', 'Data berhasil diperbarui.');
                    return $response->withStatus(200)->withHeader('Location', '/unduhan');
                } else {
                    $this->flash->addMessage('alert', 'Data gagal diperbarui.');
                    return $response->withStatus(200)->withHeader('Location', '/unduhan');
                }
            } else {
                $this->flash->addMessage('alert', 'Dokumen harus berupa pdf file atau gambar.');
                return $response->withStatus(200)->withHeader('Location', '/unduhan');
            }
        } else {
            $sqlUpdate2 = "UPDATE akademik_unduhan SET nama_file = '$namafiles' WHERE id_unduhan = '$id'";
            $stmtUpdate2 = $this->db->prepare($sqlUpdate2);
            $stmtUpdate2->execute();

            $this->flash->addMessage('alert', 'Data berhasil diperbarui.');
            return $response->withStatus(200)->withHeader('Location', '/unduhan');
        }
    }

    public function deleteUnduhan($request, $response, $args)
    {
        $id = $_GET['id'];

        $sqlSelect = "SELECT files FROM akademik_unduhan WHERE id_unduhan = '$id'";
        $stmtSelect = $this->db->prepare($sqlSelect);
        $stmtSelect->execute();
        $result = $stmtSelect->fetch();

        if ($result) {
            $fileName = $result['files'];

            $filePath = "uploads/unduhan/$fileName";
            if (file_exists($filePath)) {
                unlink($filePath);
            }

            $sqlDelete = "DELETE FROM akademik_unduhan WHERE id_unduhan = '$id'";
            $stmtDelete = $this->db->prepare($sqlDelete);

            if ($stmtDelete->execute()) {
                $this->flash->addMessage('alert', 'Horeee! Data berhasil dihapus.');
                return $response->withStatus(200)->withHeader('Location', '/unduhan');
            }
        }
    }
}
