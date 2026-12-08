<?php
// ============================================================
// Jam batas penalti (single source of truth)
// Ubah angka ini jika ingin mengubah batas waktu penalti
// ============================================================
if (!defined('JAM_BATAS_PENALTI')) define('JAM_BATAS_PENALTI', 16);


	function tgl_indo($tgl){
			$tanggal = substr($tgl,8,2);
			$bulan = getBulan(substr($tgl,5,2));
			$tahun = substr($tgl,0,4);
			return $tanggal.' '.$bulan.' '.$tahun;		 
	}	

	function tgl_grafik($tgl){
			$tanggal = substr($tgl,8,2);
			$bulan = getBulanraport(substr($tgl,5,2));
			$tahun = substr($tgl,0,4);
			return $tanggal.'_'.$bulan;		 
	}

	function tgl_raport($tgl){
			$tanggal = substr($tgl,8,2);
			$bulan = getBulanraport(substr($tgl,5,2));
			$tahun = substr($tgl,0,4);
			return $tanggal.' '.$bulan.' '.$tahun;		 
	}	

	function tgl_simpan($tgl){
			$tanggal = substr($tgl,0,2);
			$bulan = substr($tgl,3,2);
			$tahun = substr($tgl,6,4);
			return $tahun.'-'.$bulan.'-'.$tanggal;		 
	}

	function tgl_view($tgl){
			$tanggal = substr($tgl,8,2);
			$bulan = substr($tgl,5,2);
			$tahun = substr($tgl,0,4);
			return $tanggal.'-'.$bulan.'-'.$tahun;		 
	}

	function getBulan($bln){
				switch ($bln){
					case 1: 
						return "Jan";
						break;
					case 2:
						return "Feb";
						break;
					case 3:
						return "Mar";
						break;
					case 4:
						return "Apr";
						break;
					case 5:
						return "Mei";
						break;
					case 6:
						return "Jun";
						break;
					case 7:
						return "Jul";
						break;
					case 8:
						return "Agu";
						break;
					case 9:
						return "Sep";
						break;
					case 10:
						return "Okt";
						break;
					case 11:
						return "Nov";
						break;
					case 12:
						return "Des";
						break;
				}
			} 

	function getBulanraport($bln){
				switch ($bln){
					case 1: 
						return "Januari";
						break;
					case 2:
						return "Februari";
						break;
					case 3:
						return "Maret";
						break;
					case 4:
						return "April";
						break;
					case 5:
						return "Mei";
						break;
					case 6:
						return "Juni";
						break;
					case 7:
						return "Juli";
						break;
					case 8:
						return "Agustus";
						break;
					case 9:
						return "September";
						break;
					case 10:
						return "Oktober";
						break;
					case 11:
						return "November";
						break;
					case 12:
						return "Desember";
						break;
				}
			}
			
	function cek_penalti_agenda_bulk($nip, $id_tahun_akademik, $days = null) {
		$end_date = date('Y-m-d');
		$start_date = date('Y-m-01'); // Batas Pengecekan: Tanggal 1 di bulan yang sedang berjalan
		if ($days !== null && is_numeric($days)) {
			$start_date = date('Y-m-d', strtotime("-$days days"));
		}
		
		// Pastikan sistem tidak akan pernah mengecek penalti sebelum fitur ini diimplementasikan (Juli 2026)
		$batas_awal_fitur = '2026-07-01'; 
		if ($start_date < $batas_awal_fitur) {
			$start_date = $batas_awal_fitur;
		}
		
		$current_time = (int)date('H');
		
		// Jangan proses penalti sama sekali sebelum jam batas
		// Guru masih bisa mengisi agenda & absensi sampai jam batas
		if ($current_time < JAM_BATAS_PENALTI) return;

		
		$diff_days = (int)round((strtotime($end_date) - strtotime($start_date)) / 86400) + 1;

		// 1. Ambil master poin
		$poin_master = mysql_fetch_array(mysql_query("SELECT * FROM rb_master_poin_kinerja WHERE tipe_input='Sistem' AND nama_kegiatan LIKE '%Pembelajaran%' LIMIT 1"));
		$nilai_poin_minus = $poin_master ? -abs($poin_master['poin']) : -5;
		$id_poin = $poin_master ? $poin_master['id_poin'] : 3;

		// 2. Ambil SEMUA jadwal guru dari rb_jadwal_hari_pelajaran (sekali query)
		$schedules = array();
		$q_jadwal = mysql_query("SELECT a.kodejdwl, b.hari 
								 FROM rb_jadwal_pelajaran a 
								 INNER JOIN rb_jadwal_hari_pelajaran b ON a.kodejdwl = b.kodejdwl
								 WHERE a.nip='$nip' 
								 AND a.id_tahun_akademik='$id_tahun_akademik' 
								 AND a.aktif='Ya'");
		$all_kodes = array();
		while ($r = mysql_fetch_array($q_jadwal)) {
			if (!empty($r['hari'])) {
				$schedules[$r['hari']][] = $r['kodejdwl'];
			}
			$all_kodes[] = $r['kodejdwl'];
		}

		if (empty($all_kodes)) return; // Tidak ada jadwal
		$kodes_str = "'" . implode("','", $all_kodes) . "'";

		// 3. Ambil SEMUA Jurnal dalam rentang (sekali query)
		$journals = array();
		$q_jurnal = mysql_query("SELECT kodejdwl, tanggal FROM rb_journal_list 
								 WHERE users='$nip' AND tanggal >= '$start_date' AND tanggal <= '$end_date'");
		while ($r = mysql_fetch_array($q_jurnal)) {
			$journals[$r['tanggal']][$r['kodejdwl']] = true;
		}

		// 4. Ambil SEMUA Absensi dalam rentang (sekali query)
		$absensi = array();
		$q_absen = mysql_query("SELECT DISTINCT kodejdwl, tanggal FROM rb_absensi_siswa 
								WHERE kodejdwl IN ($kodes_str) AND tanggal >= '$start_date' AND tanggal <= '$end_date'");
		while ($r = mysql_fetch_array($q_absen)) {
			$absensi[$r['tanggal']][$r['kodejdwl']] = true;
		}

		// 5. Ambil SEMUA Penalti dalam rentang untuk cegah double insert (sekali query)
		$penalties = array();
		$q_pen = mysql_query("SELECT DATE(created_at) as tgl FROM rb_guru_poin_kinerja 
							  WHERE nip='$nip' AND id_poin='$id_poin' AND DATE(created_at) >= '$start_date' AND DATE(created_at) <= '$end_date'");
		while ($r = mysql_fetch_array($q_pen)) {
			$penalties[$r['tgl']] = true;
		}

		// 5b. Ambil SEMUA Agenda Kegiatan Kurikulum (termasuk rentang tanggal_selesai) untuk mengecualikan guru di agenda
		$agenda_kegiatan_dates = array();
		$q_agenda_keg = mysql_query("SELECT a.tanggal, a.tanggal_selesai FROM rb_agenda_kegiatan_kurikulum a 
		                             LEFT JOIN rb_agenda_kegiatan_kurikulum_guru b ON a.id_agenda = b.id_agenda_kegiatan 
		                             WHERE (DATE(a.tanggal) <= '$end_date' AND DATE(COALESCE(NULLIF(a.tanggal_selesai, '0000-00-00 00:00:00'), a.tanggal)) >= '$start_date') 
		                             AND (a.tipe_guru = 'semua' OR b.nip = '$nip')");
		if ($q_agenda_keg) {
			while ($r_keg = mysql_fetch_array($q_agenda_keg)) {
				$tgl_m = date('Y-m-d', strtotime($r_keg['tanggal']));
				$tgl_s = (!empty($r_keg['tanggal_selesai']) && $r_keg['tanggal_selesai'] != '0000-00-00 00:00:00') ? date('Y-m-d', strtotime($r_keg['tanggal_selesai'])) : $tgl_m;
				$cur = $tgl_m;
				while (strtotime($cur) <= strtotime($tgl_s)) {
					if ($cur >= $start_date && $cur <= $end_date) {
						$agenda_kegiatan_dates[$cur] = true;
					}
					$cur = date('Y-m-d', strtotime("$cur +1 day"));
				}
			}
		}

		// 6. Looping dari tanggal 1 bulan berjalan sampai hari ini
		$bulan_indo = array (1 => 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember');
		for ($d = 0; $d < $diff_days; $d++) {
			$tanggal_cek = date('Y-m-d', strtotime("$end_date -$d days"));
			if ($tanggal_cek < $start_date) break;
			
			// 1. Skip & Hapus penalti jika guru terdaftar di agenda kegiatan kurikulum di tanggal ini
			if (isset($agenda_kegiatan_dates[$tanggal_cek])) {
				mysql_query("DELETE FROM rb_guru_poin_kinerja WHERE nip='$nip' AND id_poin='$id_poin' AND DATE(created_at)='$tanggal_cek'");
				mysql_query("DELETE FROM rb_rekap_absen_guru WHERE nip='$nip' AND tanggal='$tanggal_cek' AND keterangan LIKE 'Auto:%'");
				continue;
			}
			
			// 2. Skip jika sudah pernah dipenalti di tanggal ini
			if (isset($penalties[$tanggal_cek])) continue;

			$timestamp = strtotime($tanggal_cek);
			$hari_inggris = date('l', $timestamp);
			$hari_indonesia = '';
			switch($hari_inggris) {
				case 'Monday': $hari_indonesia = 'Senin'; break;
				case 'Tuesday': $hari_indonesia = 'Selasa'; break;
				case 'Wednesday': $hari_indonesia = 'Rabu'; break;
				case 'Thursday': $hari_indonesia = 'Kamis'; break;
				case 'Friday': $hari_indonesia = 'Jumat'; break;
				case 'Saturday': $hari_indonesia = 'Sabtu'; break;
				case 'Sunday': $hari_indonesia = 'Minggu'; break;
			}

			if (!isset($schedules[$hari_indonesia])) continue;

			$missed_count = 0;
			foreach ($schedules[$hari_indonesia] as $kodejdwl) {
				$ada_jurnal = isset($journals[$tanggal_cek][$kodejdwl]);
				$ada_absen = isset($absensi[$tanggal_cek][$kodejdwl]);
				if (!$ada_jurnal || !$ada_absen) {
					$missed_count++;
				}
			}

			if ($missed_count > 0) {
				$total_minus = $nilai_poin_minus * $missed_count;
				
				mysql_query("INSERT INTO rb_guru_poin_kinerja 
							 (nip, id_poin, nilai_poin, id_tahun_akademik, id_journal, created_at) 
							 VALUES 
							 ('$nip', '$id_poin', '$total_minus', '$id_tahun_akademik', 0, '$tanggal_cek 16:01:00')");
			}
		}
	}
?>
