<?php

namespace App\Controllers;

use DateTime;
use Slim\Views\Twig;
use PDO;

class HomeController
{
    private $view;
    private $db;

    public function __construct(Twig $view, PDO $db)
    {
        $this->view = $view;
        $this->db = $db;
    }

    public function home($request, $response, $args)
    {
        // Fetch data for unduhan
        $sqlUnduhan = "SELECT * FROM akademik_unduhan";
        $stmtUnduhan = $this->db->prepare($sqlUnduhan);
        $stmtUnduhan->execute();
        $resUnduhan = array();

        while ($resultUnduhan = $stmtUnduhan->fetch()) {
            $unduhan['nama_file'] = $resultUnduhan['nama_file'];
            $unduhan['files'] = $resultUnduhan['files'];
            array_push($resUnduhan, $unduhan);
        }

        // Fetch data for pengumuman
        $sqlPengumuman = "SELECT * FROM akademik_pengumuman WHERE hidden=0 LIMIT 6";
        $stmtPengumuman = $this->db->prepare($sqlPengumuman);
        $stmtPengumuman->execute();
        $resPengumuman = array();

        while ($resultPengumuman = $stmtPengumuman->fetch()) {
            $limitTeks = 200;
            $teksTerpotong = substr(strip_tags($resultPengumuman['isi']), 0, $limitTeks);

            $pengumuman['id'] = $resultPengumuman['id_pengumuman'];
            $pengumuman['judul'] = $resultPengumuman['judul'];
            $pengumuman['isi'] = $teksTerpotong;
            $tanggal['tanggal'] = $resultPengumuman['tanggal'];

            array_push($resPengumuman, $pengumuman);
        }

        // Fetch data for kalender
        $sqlKalender = "SELECT * FROM akademik_kalender";
        $stmtKalender = $this->db->prepare($sqlKalender);
        $stmtKalender->execute();
        $resKalender = array();

        while ($resultKalender = $stmtKalender->fetch()) {
            $tanggal_akhir_modify = "";

            if ($resultKalender['tanggal_end'] != "") {
                $date = new DateTime($resultKalender['tanggal_end']);
                $date->modify('+1 day');
                $tanggal_akhir_modify = $date->format('Y-m-d');
            }

            $kalender['title'] = $resultKalender['judul'];
            $kalender['start'] = $resultKalender['tanggal_start'];
            $kalender['end'] = $tanggal_akhir_modify;
            array_push($resKalender, $kalender);
        }


        $data = [
            "unduhan" => $resUnduhan,
            "pengumuman" => $resPengumuman,
            "kalender" => json_encode($resKalender)
        ];

        return $this->view->render($response, 'index.html', ["data" => $data]);
    }
}
