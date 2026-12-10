class MesinModel {
  final int id;
  final String namaMesin;
  final String kodeMesin;
  final String tipeMesin; // 'bubut' atau 'pendukung'
  final String statusOperasional; // 'Off', 'Idle', 'Active', 'Offline'
  final String tingkatKondisi; // 'Normal', 'Waspada', 'Kritis', 'Belum Terkalibrasi'
  final double jkbHariIni;
  final double suhuTerkini;
  final double getaranTerkini;
  final String? jadwalTerdekat;
  final String? namaTugasTerdekat;
  final String terakhirUpdate;
@override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is MesinModel && other.id == id;
  }

  @override
  int get hashCode => id.hashCode;
  MesinModel({
    required this.id,
    required this.namaMesin,
    required this.kodeMesin,
    required this.tipeMesin,
    required this.statusOperasional,
    required this.tingkatKondisi,
    required this.jkbHariIni,
    required this.suhuTerkini,
    required this.getaranTerkini,
    this.jadwalTerdekat,
    this.namaTugasTerdekat,
    required this.terakhirUpdate,
    
  });

  static int _toInt(dynamic value, {int fallback = 0}) {
    if (value == null) return fallback;
    if (value is int) return value;
    if (value is double) return value.toInt();
    return int.tryParse(value.toString()) ?? fallback;
  }

  static double _toDouble(dynamic value, {double fallback = 0.0}) {
    if (value == null) return fallback;
    if (value is double) return value;
    if (value is int) return value.toDouble();
    return double.tryParse(value.toString()) ?? fallback;
  }

  factory MesinModel.fromJson(Map<String, dynamic> json) {
    final sensor = json['sensor_terkini'] is Map
        ? Map<String, dynamic>.from(json['sensor_terkini'])
        : (json['latest_sensor'] is Map
            ? Map<String, dynamic>.from(json['latest_sensor'])
            : <String, dynamic>{});

    final rawTipe = (json['tipe_mesin'] ??
            json['tipe'] ??
            json['jenis_mesin'] ??
            'bubut')
        .toString()
        .toLowerCase();

    final normalizedTipe = rawTipe.contains('pendukung') ? 'pendukung' : 'bubut';

    return MesinModel(
      id: _toInt(json['id']),
      namaMesin: (json['nama_mesin'] ?? json['nama'] ?? json['name'] ?? 'Mesin')
          .toString(),
      kodeMesin: (json['kode_mesin'] ?? json['kode'] ?? 'MCH-01').toString(),
      tipeMesin: normalizedTipe,
      statusOperasional:
          (json['status_operasional'] ?? json['status'] ?? 'Off').toString(),
      tingkatKondisi:
          (json['tingkat_kondisi'] ?? json['kondisi'] ?? 'Normal').toString(),
      jkbHariIni: _toDouble(
        json['jkb_hari_ini'] ?? json['jkb'] ?? sensor['jkb_hari_ini'],
      ),
      suhuTerkini: _toDouble(
        json['suhu_terkini'] ?? json['suhu'] ?? sensor['suhu'],
      ),
      getaranTerkini: _toDouble(
        json['getaran_terkini'] ??
            json['getaran'] ??
            sensor['getaran'] ??
            sensor['getaran_rms'],
      ),
      jadwalTerdekat: json['jadwal_terdekat']?.toString(),
      namaTugasTerdekat: json['nama_tugas_terdekat']?.toString(),
      terakhirUpdate: (json['terakhir_update'] ??
              sensor['waktu'] ??
              sensor['created_at'] ??
              json['updated_at'] ??
              'Baru saja')
          .toString(),
    );
  }
}