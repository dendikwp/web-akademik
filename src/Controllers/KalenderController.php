<?php

namespace App\Controllers;

use Slim\Views\Twig;
use PDO;
use Slim\Flash\Messages;

class KalenderController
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

    public function AdminKalender($request, $response, $args)
    {
        $sql = "SELECT * FROM akademik_kalender";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $res = array();

        while ($result = $stmt->fetch()) {
            $kalender['id'] = $result['id_kalender'];
            $kalender['judul'] = $result['judul'];
            $kalender['tanggal_start'] = $result['tanggal_start'];
            $kalender['tanggal_end'] = $result['tanggal_end'];
            array_push($res, $kalender);
        }
        $messages = $this->flash->getMessages();

        $dataArr = [
            "kalenderData" => $res,
            "messages" => $messages['alert'][0] ?? ""
        ];
        return $this->view->render($response, '/admin/kalender.html',  $dataArr);
        // return $response->withJson($dataArr);
    }

    public function addKalender($request, $response, $args)
    {
        $data = $request->getParsedBody();
        $judul = $data['judul'];
        $tanggal_start = $data['tanggal_start'];
        $tanggal_end = $data['tanggal_end'];


        $sql = "INSERT INTO akademik_kalender (judul, tanggal_start, tanggal_end) VALUES ('$judul', '$tanggal_start', '$tanggal_end')";
        $stmt = $this->db->prepare($sql);

        if ($stmt->execute()) {
            $this->flash->addMessage('alert', 'Horeee! Data berhasil ditambahkan.');
            return $response->withStatus(200)->withHeader('Location', '/kalender');
        } else {
            return $response->withStatus(500)->withJson(['error' => 'Failed to insert data']);
        }
    }

    public function updateKalender($request, $response)
    {
        $id = $_GET['id'];
        $data = $request->getParsedBody();
        $judul = $data['judul'];
        $tanggal_start = $data['tanggal_start'];
        $tanggal_end = $data['tanggal_end'];

        $sqlUpdate = "UPDATE akademik_kalender SET judul = '$judul', tanggal_start = '$tanggal_start',tanggal_end = '$tanggal_end' WHERE id_kalender = '$id'";
        $stmtUpdate = $this->db->prepare($sqlUpdate);

        if ($stmtUpdate->execute()) {
            $this->flash->addMessage('alert', 'Horeee! Data berhasil diupdate.');
            return $response->withStatus(200)->withHeader('Location', '/kalender');
        } else {
            $this->flash->addMessage('alert', 'Oops! Gagal melakukan update data.');
            return $response->withStatus(500)->withHeader('Location', '/kalender');
        }
    }

    public function deleteKalender($request, $response, $args)
    {
        $id = $_GET['id'];

        $sqlDelete = "DELETE FROM akademik_kalender WHERE id_kalender = '$id'";
        $stmtDelete = $this->db->prepare($sqlDelete);

        if ($stmtDelete->execute()) {
            $this->flash->addMessage('alert', 'Horeee! Data berhasil dihapus.');
            return $response->withStatus(200)->withHeader('Location', '/kalender');
        }
    }
}
