import 'dart:async';
import 'package:flutter/material.dart';
import '../core/constants/api_constants.dart';
import '../core/network/api_client.dart';
import '../models/mesin_model.dart';

class DashboardProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();
  Timer? _pollingTimer;

  bool _isLoading = false;
  List<MesinModel> _mesinBubutList = [];
  List<MesinModel> _mesinPendukungList = [];
  int _tugasJatuhTempo = 0;
  int _tugasTerlambat = 0;

  bool get isLoading => _isLoading;
  List<MesinModel> get mesinBubutList => _mesinBubutList;
  List<MesinModel> get mesinPendukungList => _mesinPendukungList;
  int get tugasJatuhTempo => _tugasJatuhTempo;
  int get tugasTerlambat => _tugasTerlambat;

  /// Mulai tarik data sensor otomatis setiap 5 detik
  void startPolling({Duration interval = const Duration(seconds: 5)}) {
    stopPolling();
    _pollingTimer = Timer.periodic(interval, (_) {
      loadDashboardData(silent: true);
    });
  }

  /// Hentikan polling saat keluar dari halaman Beranda
  void stopPolling() {
    _pollingTimer?.cancel();
    _pollingTimer = null;
  }

  Future<void> loadDashboardData({bool silent = false}) async {
    if (!silent) {
      _isLoading = true;
      notifyListeners();
    }

    try {
      final resMesin = await _apiClient.dio.get(ApiConstants.mesins);
      final dataMesin = resMesin.data;
      final List rawMesin = dataMesin is List
          ? dataMesin
          : (dataMesin is Map && dataMesin['data'] is List
              ? dataMesin['data']
              : []);

      final allMesin = rawMesin
          .map((e) => MesinModel.fromJson(Map<String, dynamic>.from(e)))
          .toList();

      _mesinBubutList = allMesin
          .where((m) => m.tipeMesin.toLowerCase() == 'bubut')
          .toList();
      _mesinPendukungList = allMesin
          .where((m) => m.tipeMesin.toLowerCase() != 'bubut')
          .toList();
    } catch (_) {
      if (!silent) {
        _mesinBubutList = [];
        _mesinPendukungList = [];
      }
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
      if (!silent) {
        _tugasJatuhTempo = 0;
        _tugasTerlambat = 0;
      }
    }

    if (!silent) {
      _isLoading = false;
    }
    notifyListeners();
  }

  @override
  void dispose() {
    stopPolling();
    super.dispose();
  }
}