<?php

namespace App\Controllers;

use Slim\Views\Twig;
use PDO;
use Slim\Flash\Messages;


class PengumumanController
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

    public function lpPengumuman($request, $response, $args)
    {
        $page = $request->getQueryParam('page', 1); 
        $perPage = 12; 

        $offset = ($page - 1) * $perPage;
    
        $sql = "SELECT * FROM akademik_pengumuman WHERE hidden=0 LIMIT :perPage OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':perPage', $perPage, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $res = array();
    
        while ($result = $stmt->fetch()) {
            $limitTeks = 200;
            $teksTerpotong = substr(strip_tags($result['isi']), 0, $limitTeks);
    
            $pengumuman['id'] = $result['id_pengumuman'];
            $pengumuman['judul'] = $result['judul'];
            $pengumuman['isi'] = $teksTerpotong;
            $pengumuman['tanggal'] =   $result['tanggal'];
            array_push($res, $pengumuman);
        }
    
        // Count total number of records for pagination
        $countSql = "SELECT COUNT(*) as total FROM akademik_pengumuman";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute();
        $totalRecords = $countStmt->fetchColumn();
    
        $totalPages = ceil($totalRecords / $perPage);
    
        $messages = $this->flash->getMessages();
    
        $dataArr = [
            "pengumumanAllData" => $res,
            "messages" => $messages['alert'][0] ?? "",
            "currentPage" => $page,
            "totalPages" => $totalPages
        ];
        return $this->view->render($response, 'list-pengumuman.html', $dataArr);
        // return $response->withJson($dataArr);
    }

    public function detailPengumuman($request, $response, $args)
    {
        $idPengumuman = $args["id"] ?? null;

        $sql = "SELECT * FROM akademik_pengumuman WHERE id_pengumuman='$idPengumuman'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $res = array();

        while ($result = $stmt->fetch()) {
            $pengumuman['judul'] = $result['judul'];
            $pengumuman['isi'] = strip_tags($result['isi']);
            $pengumuman['tanggal'] = $result['tanggal'];

            array_push($res, $pengumuman);
        }

        $dataArr = [
            "pengumumanData" => $res
        ];

        return $this->view->render($response, 'detail-pengumuman.html', $dataArr);
    }

    public function adminPengumuman($request, $response, $args)
    {
        $sql = "SELECT * FROM akademik_pengumuman";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $res = array();

        while ($result = $stmt->fetch()) {
            $pengumuman['id'] = $result['id_pengumuman'];
            $pengumuman['judul'] = $result['judul'];
            $pengumuman['isi'] = strip_tags($result['isi']);
            $pengumuman['hidden'] = $result['hidden'];
            $pengumuman['tanggal'] = $result['tanggal'];

            array_push($res, $pengumuman);
        }
        $messages = $this->flash->getMessages();

        $dataArr = [
            "pengumumanData" => $res,
            "messages" => $messages['alert'][0] ?? ""
        ];
        return $this->view->render($response, '/admin/pengumuman.html', $dataArr);
    }

    public function addPengumuman($request, $response, $args)
    {
        $data = $request->getParsedBody();


        $judul = $data['judul'];
        $isi = $data['isi'];

        $tanggal = date('d-m-Y ');

        $sql = "INSERT INTO akademik_pengumuman (judul, isi, tanggal) VALUES ('$judul', '$isi', '$tanggal')";
        $stmt = $this->db->prepare($sql);

        if ($stmt->execute()) {
            $this->flash->addMessage('alert', 'Horeee! Data berhasil ditambahkan.');
            return $response->withStatus(200)->withHeader('Location', '/pengumuman');
        } else {
            return $response->withStatus(500)->withJson(['error' => 'Failed to insert data']);
        }
    }

    public function updatePengumuman($request, $response)
    {
        $id = $_GET['id'];
        $data = $request->getParsedBody();
        $judul = $data['judul'];
        $isi = $data['isi'];

        $sqlUpdate = "UPDATE akademik_pengumuman SET judul = '$judul', isi = '$isi' WHERE id_pengumuman = '$id'";
        $stmtUpdate = $this->db->prepare($sqlUpdate);

        if ($stmtUpdate->execute()) {
            $this->flash->addMessage('alert', 'Horeee! Data berhasil diupdate.');
            return $response->withStatus(200)->withHeader('Location', '/pengumuman');
        } else {
            $this->flash->addMessage('alert', 'Oops! Gagal melakukan update data.');
            return $response->withStatus(500)->withHeader('Location', '/pengumuman');
        }
    }

    public function hiddenPengumuman($request, $response)
    {
        $id = $_GET['id'];
        $hidden = $_GET['sts'];

        $sql = "UPDATE akademik_pengumuman SET hidden = '$hidden' WHERE id_pengumuman = '$id'";
        $stmt = $this->db->prepare($sql);
        $success = $stmt->execute();

        if ($success) {
            $this->flash->addMessage('alert', 'Sudah! Data berhasil diubah.');
            return $response->withStatus(200)->withHeader('Location', '/pengumuman');
        }
    }

    public function deletePengumuman($request, $response, $args)
    {
        $id = $_GET['id'];

        $sqlDelete = "DELETE FROM akademik_pengumuman WHERE id_pengumuman = '$id'";
        $stmtDelete = $this->db->prepare($sqlDelete);

        if ($stmtDelete->execute()) {
            $this->flash->addMessage('alert', 'Horeee! Data berhasil dihapus.');
            return $response->withStatus(200)->withHeader('Location', '/pengumuman');
        }
    }

    public function addPagePengumuman($request, $response, $args)
    {
        return $this->view->render($response, '/admin/add-pengumuman.html');
    }

    public function editPagePengumuman($request, $response, $args)
    {
        $idPengumuman = $_GET["id"] ?? null;

        $sql = "SELECT * FROM akademik_pengumuman WHERE id_pengumuman='$idPengumuman'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $res = array();

        while ($result = $stmt->fetch()) {
            $pengumuman['id'] = $result['id_pengumuman'];
            $pengumuman['judul'] = $result['judul'];
            $pengumuman['isi'] = $result['isi'];

            array_push($res, $pengumuman);
        }

        $dataArr = [
            "detail" => $res[0]
        ];

        return $this->view->render($response, '/admin/edit-pengumuman.html', $dataArr);
    }
}
