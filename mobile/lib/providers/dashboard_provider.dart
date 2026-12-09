import 'package:flutter/material.dart';
import '../core/constants/api_constants.dart';
import '../core/network/api_client.dart';
import '../models/mesin_model.dart';

class DashboardProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();

  bool _isLoading = false;
  bool _isUsingDummy = false;
  List<MesinModel> _mesinBubutList = [];
  List<MesinModel> _mesinPendukungList = [];
  int _tugasJatuhTempo = 0;
  int _tugasTerlambat = 0;

  bool get isLoading => _isLoading;
  bool get isUsingDummy => _isUsingDummy;
  List<MesinModel> get mesinBubutList => _mesinBubutList;
  List<MesinModel> get mesinPendukungList => _mesinPendukungList;
  int get tugasJatuhTempo => _tugasJatuhTempo;
  int get tugasTerlambat => _tugasTerlambat;

  Future<void> loadDashboardData() async {
    _isLoading = true;
    notifyListeners();

    bool mesinLoaded = false;

    try {
      final resMesin = await _apiClient.dio.get(ApiConstants.mesins);
      final dataMesin = resMesin.data;
      final List rawMesin = dataMesin is List
          ? dataMesin
          : (dataMesin is Map && dataMesin['data'] is List
              ? dataMesin['data']
              : []);

      if (rawMesin.isNotEmpty) {
        final allMesin = rawMesin
            .map((e) => MesinModel.fromJson(Map<String, dynamic>.from(e)))
            .toList();

        _mesinBubutList = allMesin
            .where((m) => m.tipeMesin.toLowerCase() == 'bubut')
            .toList();
        _mesinPendukungList = allMesin
            .where((m) => m.tipeMesin.toLowerCase() != 'bubut')
            .toList();

        mesinLoaded = true;
        _isUsingDummy = false;
      }
    } catch (_) {
      mesinLoaded = false;
    }

    // Ambil ringkasan jadwal maintenance agar selaras dengan web
    try {
      final resJadwal = await _apiClient.dio.get(
        '/maintenance/jadwal',
        queryParameters: {'status': 'perlu_perhatian'},
      );
      final dataJadwal = resJadwal.data;
      if (dataJadwal is Map) {
        final ringkasan = dataJadwal['ringkasan'];
        if (ringkasan is Map) {
          _tugasJatuhTempo = (ringkasan['mendekati'] ?? 0) as int;
          _tugasTerlambat = (ringkasan['terlambat'] ?? 0) as int;
        } else if (dataJadwal['data'] is List) {
          final List items = dataJadwal['data'];
          _tugasJatuhTempo = items
              .where((item) => item['status_jadwal'] == 'mendekati')
              .length;
          _tugasTerlambat = items
              .where((item) => item['status_jadwal'] == 'terlambat')
              .length;
        }
      }
    } catch (_) {
      if (!mesinLoaded) {
        _tugasJatuhTempo = 2;
        _tugasTerlambat = 1;
      }
    }

    if (!mesinLoaded) {
      _loadDummyData();
    }

    _isLoading = false;
    notifyListeners();
  }

  void _loadDummyData() {
    _isUsingDummy = true;
    _tugasJatuhTempo = 2;
    _tugasTerlambat = 1;

    _mesinBubutList = [
      MesinModel(
        id: 1,
        namaMesin: 'Mesin Bubut CNC-01 (Utama)',
        kodeMesin: 'LTH-01',
        tipeMesin: 'bubut',
        statusOperasional: 'Active',
        tingkatKondisi: 'Normal',
        jkbHariIni: 5.4,
        suhuTerkini: 42.5,
        getaranTerkini: 1.8,
        terakhirUpdate: '10 detik lalu',
      ),
      MesinModel(
        id: 2,
        namaMesin: 'Mesin Bubut Manual-02',
        kodeMesin: 'LTH-02',
        tipeMesin: 'bubut',
        statusOperasional: 'Idle',
        tingkatKondisi: 'Waspada',
        jkbHariIni: 3.2,
        suhuTerkini: 51.0,
        getaranTerkini: 3.4,
        terakhirUpdate: '1 menit lalu',
      ),
    ];

    _mesinPendukungList = [
      MesinModel(
        id: 3,
        namaMesin: 'Mesin Las Inverter',
        kodeMesin: 'SUP-01',
        tipeMesin: 'pendukung',
        statusOperasional: 'Off',
        tingkatKondisi: 'Normal',
        jkbHariIni: 0,
        suhuTerkini: 0,
        getaranTerkini: 0,
        namaTugasTerdekat: 'Cek Kabel & Kipas Pendingin',
        jadwalTerdekat: 'Besok, 09:00',
        terakhirUpdate: '-',
      ),
      MesinModel(
        id: 4,
        namaMesin: 'Mesin Gerinda Duduk',
        kodeMesin: 'SUP-02',
        tipeMesin: 'pendukung',
        statusOperasional: 'Off',
        tingkatKondisi: 'Normal',
        jkbHariIni: 0,
        suhuTerkini: 0,
        getaranTerkini: 0,
        namaTugasTerdekat: 'Penggantian Batu Gerinda',
        jadwalTerdekat: 'Terlambat 2 hari',
        terakhirUpdate: '-',
      ),
      MesinModel(
        id: 5,
        namaMesin: 'Mesin Milling & Bor',
        kodeMesin: 'SUP-03',
        tipeMesin: 'pendukung',
        statusOperasional: 'Off',
        tingkatKondisi: 'Normal',
        jkbHariIni: 0,
        suhuTerkini: 0,
        getaranTerkini: 0,
        namaTugasTerdekat: 'Pelumasan Meja Eretan',
        jadwalTerdekat: '3 hari lagi',
        terakhirUpdate: '-',
      ),
    ];
  }
}