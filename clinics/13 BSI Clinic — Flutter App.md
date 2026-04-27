# BSI Clinic — Flutter App (Client Mobile)

> Flutter 3.x (stable) | State Management: Provider | Navigation: go_router

---

## `pubspec.yaml`

```yaml
name: bsi_clinic
description: BSI Clinic — Aplikasi Pasien

publish_to: 'none'
version: 1.0.0+1

environment:
  sdk: '>=3.0.0 <4.0.0'

dependencies:
  flutter:
    sdk: flutter

  # HTTP & Networking
  dio: ^5.4.0                      # HTTP client dengan interceptors
  
  # State Management
  provider: ^6.1.0                 # State management

  # Navigation
  go_router: ^13.0.0               # Declarative routing

  # Secure Storage
  flutter_secure_storage: ^9.0.0   # Simpan JWT token dengan aman

  # UI
  cached_network_image: ^3.3.1     # Cache gambar dari network
  fl_chart: ^0.67.0                # Grafik untuk hasil lab
  table_calendar: ^3.1.0           # Kalender untuk booking

  # Utilities
  intl: ^0.19.0                    # Format tanggal & angka Indonesia
  
  # Optional
  local_auth: ^2.2.0               # Biometric/fingerprint lock

dev_dependencies:
  flutter_test:
    sdk: flutter
  flutter_lints: ^3.0.0
  build_runner: ^2.4.0

flutter:
  uses-material-design: true
  assets:
    - assets/images/
    - assets/icons/
```

---

## `lib/main.dart`

```dart
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'app.dart';
import 'features/auth/providers/auth_provider.dart';
import 'features/booking/providers/booking_provider.dart';
import 'features/iv_therapy/providers/iv_provider.dart';
import 'features/emr/providers/emr_provider.dart';
import 'features/blood_test/providers/blood_test_provider.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(
    MultiProvider(
      providers: [
        ChangeNotifierProvider(create: (_) => AuthProvider()),
        ChangeNotifierProvider(create: (_) => BookingProvider()),
        ChangeNotifierProvider(create: (_) => IVProvider()),
        ChangeNotifierProvider(create: (_) => EMRProvider()),
        ChangeNotifierProvider(create: (_) => BloodTestProvider()),
      ],
      child: const BSIClinicApp(),
    ),
  );
}
```

---

## `lib/app.dart`

```dart
import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';
import 'core/theme/app_theme.dart';
import 'features/auth/presentation/login_screen.dart';
import 'features/auth/presentation/change_password_screen.dart';
import 'features/home/presentation/home_screen.dart';
import 'features/booking/presentation/booking_screen.dart';
import 'features/booking/presentation/slot_picker_screen.dart';
import 'features/booking/presentation/booking_confirm_screen.dart';
import 'features/booking/presentation/booking_list_screen.dart';
import 'features/iv_therapy/presentation/iv_therapy_screen.dart';
import 'features/iv_therapy/presentation/chair_availability_screen.dart';
import 'features/iv_therapy/presentation/iv_confirm_screen.dart';
import 'features/iv_therapy/presentation/iv_history_screen.dart';
import 'features/blood_test/presentation/blood_test_list_screen.dart';
import 'features/blood_test/presentation/blood_test_result_screen.dart';
import 'features/emr/presentation/emr_list_screen.dart';
import 'features/emr/presentation/emr_detail_screen.dart';
import 'features/profile/presentation/profile_screen.dart';
import 'features/notifications/presentation/notification_screen.dart';
import 'features/auth/providers/auth_provider.dart';

class BSIClinicApp extends StatelessWidget {
  const BSIClinicApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp.router(
      title: 'BSI Clinic',
      theme: AppTheme.light,
      routerConfig: _buildRouter(context),
      debugShowCheckedModeBanner: false,
    );
  }

  GoRouter _buildRouter(BuildContext context) {
    return GoRouter(
      initialLocation: '/login',
      redirect: (context, state) {
        final auth = Provider.of<AuthProvider>(context, listen: false);
        final isLoggedIn = auth.isLoggedIn;
        final isLoginPage = state.matchedLocation == '/login';

        if (!isLoggedIn && !isLoginPage) return '/login';
        if (isLoggedIn && isLoginPage) return '/home';
        return null;
      },
      routes: [
        GoRoute(path: '/login', builder: (_, __) => const LoginScreen()),
        GoRoute(path: '/home', builder: (_, __) => const HomeScreen()),
        GoRoute(path: '/bookings', builder: (_, __) => const BookingListScreen()),
        GoRoute(path: '/bookings/new', builder: (_, __) => const BookingScreen()),
        GoRoute(
          path: '/bookings/new/slots',
          builder: (_, state) => SlotPickerScreen(extra: state.extra as Map<String, dynamic>),
        ),
        GoRoute(
          path: '/bookings/new/confirm',
          builder: (_, state) => BookingConfirmScreen(extra: state.extra as Map<String, dynamic>),
        ),
        GoRoute(path: '/iv-therapy', builder: (_, __) => const IVTherapyScreen()),
        GoRoute(
          path: '/iv-therapy/chairs',
          builder: (_, state) => ChairAvailabilityScreen(extra: state.extra as Map<String, dynamic>),
        ),
        GoRoute(
          path: '/iv-therapy/confirm',
          builder: (_, state) => IVConfirmScreen(extra: state.extra as Map<String, dynamic>),
        ),
        GoRoute(path: '/iv-therapy/history', builder: (_, __) => const IVHistoryScreen()),
        GoRoute(path: '/blood-tests', builder: (_, __) => const BloodTestListScreen()),
        GoRoute(
          path: '/blood-tests/:id',
          builder: (_, state) => BloodTestResultScreen(id: int.parse(state.pathParameters['id']!)),
        ),
        GoRoute(path: '/emr', builder: (_, __) => const EMRListScreen()),
        GoRoute(
          path: '/emr/:id',
          builder: (_, state) => EMRDetailScreen(id: int.parse(state.pathParameters['id']!)),
        ),
        GoRoute(path: '/profile', builder: (_, __) => const ProfileScreen()),
        GoRoute(path: '/notifications', builder: (_, __) => const NotificationScreen()),
        GoRoute(path: '/change-password', builder: (_, __) => const ChangePasswordScreen()),
      ],
    );
  }
}
```

---

## `lib/core/constants/api_constants.dart`

```dart
class ApiConstants {
  ApiConstants._();

  // ── Base URL ─────────────────────────────────────────
  static const String baseUrl = 'https://api.bsiclinic.id/api/v1';
  // Development (Android Emulator):
  // static const String baseUrl = 'http://10.0.2.2:8000/api/v1';

  // ── Auth ─────────────────────────────────────────────
  static const String login          = '/auth/login';
  static const String logout         = '/auth/logout';
  static const String refresh        = '/auth/refresh';
  static const String me             = '/auth/me';
  static const String changePassword = '/auth/change-password';

  // ── Branches & Services ──────────────────────────────
  static const String branches = '/branches';
  static const String services = '/services';

  // ── Doctors & Slots ──────────────────────────────────
  static const String doctors        = '/doctors';
  static const String slotsAvailable = '/slots/available';
  static const String slotsLock      = '/slots/lock';

  // ── Bookings ─────────────────────────────────────────
  static const String bookings = '/bookings';

  // ── IV Therapy ───────────────────────────────────────
  static const String ivChairs       = '/iv-therapy/chairs';
  static const String ivAvailability = '/iv-therapy/availability';
  static const String ivBookings     = '/iv-therapy/bookings';

  // ── Blood Test ───────────────────────────────────────
  static const String bloodTests = '/blood-tests';

  // ── EMR ──────────────────────────────────────────────
  static const String emr = '/emr';

  // ── Patient Profile ──────────────────────────────────
  static const String patientProfile = '/patient/profile';

  // ── Notifications ────────────────────────────────────
  static const String notifications = '/notifications';
}
```

---

## `lib/core/storage/secure_storage.dart`

```dart
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

class SecureStorage {
  static const _storage = FlutterSecureStorage();

  static const _keyToken      = 'bsi_jwt_token';
  static const _keyPatientId  = 'bsi_patient_id';
  static const _keyMRN        = 'bsi_mrn';
  static const _keyBranchCode = 'bsi_branch_code';

  // ── Token ─────────────────────────────────────────
  static Future<void> saveToken(String token) =>
      _storage.write(key: _keyToken, value: token);

  static Future<String?> getToken() =>
      _storage.read(key: _keyToken);

  static Future<void> deleteToken() =>
      _storage.delete(key: _keyToken);

  // ── Patient Info ──────────────────────────────────
  static Future<void> savePatientInfo({
    required int id,
    required String mrn,
    required String branchCode,
  }) async {
    await Future.wait([
      _storage.write(key: _keyPatientId,  value: id.toString()),
      _storage.write(key: _keyMRN,        value: mrn),
      _storage.write(key: _keyBranchCode, value: branchCode),
    ]);
  }

  static Future<String?> getMRN() => _storage.read(key: _keyMRN);

  // ── Clear All ─────────────────────────────────────
  static Future<void> clearAll() => _storage.deleteAll();
}
```

---

## `lib/core/network/api_client.dart`

```dart
import 'package:dio/dio.dart';
import '../constants/api_constants.dart';
import '../storage/secure_storage.dart';
import 'auth_interceptor.dart';

class ApiClient {
  static Dio? _instance;

  static Dio get instance {
    _instance ??= _createDio();
    return _instance!;
  }

  static Dio _createDio() {
    final dio = Dio(BaseOptions(
      baseUrl:        ApiConstants.baseUrl,
      connectTimeout: const Duration(seconds: 10),
      receiveTimeout: const Duration(seconds: 30),
      headers: {
        'Accept':       'application/json',
        'Content-Type': 'application/json',
      },
    ));

    dio.interceptors.add(AuthInterceptor(dio));
    dio.interceptors.add(LogInterceptor(
      requestBody:  true,
      responseBody: true,
      error:        true,
    ));

    return dio;
  }

  static void reset() => _instance = null;
}
```

---

## `lib/core/network/auth_interceptor.dart`

```dart
import 'package:dio/dio.dart';
import '../storage/secure_storage.dart';
import '../constants/api_constants.dart';

class AuthInterceptor extends Interceptor {
  final Dio dio;
  AuthInterceptor(this.dio);

  @override
  Future<void> onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    final token = await SecureStorage.getToken();
    if (token != null) {
      options.headers['Authorization'] = 'Bearer $token';
    }
    super.onRequest(options, handler);
  }

  @override
  Future<void> onError(
    DioException err,
    ErrorInterceptorHandler handler,
  ) async {
    // Auto refresh token on 401
    if (err.response?.statusCode == 401) {
      final data = err.response?.data;
      if (data?['code'] == 'TOKEN_EXPIRED') {
        try {
          final newToken = await _refreshToken();
          if (newToken != null) {
            // Retry original request dengan token baru
            final opts = err.requestOptions;
            opts.headers['Authorization'] = 'Bearer $newToken';
            final response = await dio.fetch(opts);
            return handler.resolve(response);
          }
        } catch (_) {
          await SecureStorage.clearAll();
        }
      }
    }
    super.onError(err, handler);
  }

  Future<String?> _refreshToken() async {
    final response = await dio.post(ApiConstants.refresh);
    if (response.statusCode == 200) {
      final token = response.data['data']['token']['access_token'] as String;
      await SecureStorage.saveToken(token);
      return token;
    }
    return null;
  }
}
```

---

## `lib/features/auth/providers/auth_provider.dart`

```dart
import 'package:flutter/foundation.dart';
import '../data/auth_repository.dart';
import '../data/models/auth_response.dart';
import '../../../core/storage/secure_storage.dart';

enum AuthStatus { unknown, authenticated, unauthenticated }

class AuthProvider extends ChangeNotifier {
  final _repo = AuthRepository();

  AuthStatus _status  = AuthStatus.unknown;
  AuthResponse? _auth;
  String? _error;
  bool _loading = false;

  AuthStatus   get status   => _status;
  AuthResponse? get auth    => _auth;
  String?      get error    => _error;
  bool         get loading  => _loading;
  bool         get isLoggedIn => _status == AuthStatus.authenticated;

  AuthProvider() {
    _checkAuth();
  }

  Future<void> _checkAuth() async {
    final token = await SecureStorage.getToken();
    _status = token != null ? AuthStatus.authenticated : AuthStatus.unauthenticated;
    notifyListeners();
  }

  Future<bool> login(String medicalRecordNo, String password) async {
    _loading = true;
    _error   = null;
    notifyListeners();

    try {
      _auth   = await _repo.login(medicalRecordNo, password);
      _status = AuthStatus.authenticated;
      return true;
    } catch (e) {
      _error  = e.toString();
      _status = AuthStatus.unauthenticated;
      return false;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<void> logout() async {
    try { await _repo.logout(); } catch (_) {}
    await SecureStorage.clearAll();
    _auth   = null;
    _status = AuthStatus.unauthenticated;
    notifyListeners();
  }
}
```

---

## `lib/features/auth/data/auth_repository.dart`

```dart
import '../../../core/network/api_client.dart';
import '../../../core/constants/api_constants.dart';
import '../../../core/storage/secure_storage.dart';
import 'models/auth_response.dart';

class AuthRepository {
  final _dio = ApiClient.instance;

  Future<AuthResponse> login(String medicalRecordNo, String password) async {
    final response = await _dio.post(ApiConstants.login, data: {
      'medical_record_no': medicalRecordNo,
      'password':          password,
    });

    final auth = AuthResponse.fromJson(response.data['data']);
    await SecureStorage.saveToken(auth.token.accessToken);
    await SecureStorage.savePatientInfo(
      id:         auth.patient.id,
      mrn:        auth.patient.medicalRecordNo,
      branchCode: auth.patient.branchCode,
    );
    return auth;
  }

  Future<void> logout() async {
    await _dio.post(ApiConstants.logout);
  }

  Future<Map<String, dynamic>> getProfile() async {
    final response = await _dio.get(ApiConstants.me);
    return response.data['data'] as Map<String, dynamic>;
  }
}
```

---

## `lib/features/auth/data/models/auth_response.dart`

```dart
class AuthResponse {
  final TokenData token;
  final PatientInfo patient;

  const AuthResponse({required this.token, required this.patient});

  factory AuthResponse.fromJson(Map<String, dynamic> json) => AuthResponse(
    token:   TokenData.fromJson(json['token'] as Map<String, dynamic>),
    patient: PatientInfo.fromJson(json['patient'] as Map<String, dynamic>),
  );
}

class TokenData {
  final String accessToken;
  final String tokenType;
  final String expiresAt;

  const TokenData({
    required this.accessToken,
    required this.tokenType,
    required this.expiresAt,
  });

  factory TokenData.fromJson(Map<String, dynamic> json) => TokenData(
    accessToken: json['access_token'] as String,
    tokenType:   json['token_type'] as String,
    expiresAt:   json['expires_at'] as String,
  );
}

class PatientInfo {
  final int id;
  final String medicalRecordNo;
  final String name;
  final String branch;
  final String branchCode;

  const PatientInfo({
    required this.id,
    required this.medicalRecordNo,
    required this.name,
    required this.branch,
    required this.branchCode,
  });

  factory PatientInfo.fromJson(Map<String, dynamic> json) => PatientInfo(
    id:              json['id'] as int,
    medicalRecordNo: json['medical_record_no'] as String,
    name:            json['name'] as String,
    branch:          json['branch'] as String,
    branchCode:      json['branch_code'] as String,
  );
}
```

---

## `lib/features/auth/presentation/login_screen.dart`

```dart
import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';
import '../providers/auth_provider.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _mrnCtrl  = TextEditingController();
  final _passCtrl = TextEditingController();
  bool _obscure   = true;

  @override
  void dispose() {
    _mrnCtrl.dispose();
    _passCtrl.dispose();
    super.dispose();
  }

  Future<void> _login() async {
    if (!_formKey.currentState!.validate()) return;

    final auth    = context.read<AuthProvider>();
    final success = await auth.login(_mrnCtrl.text.trim(), _passCtrl.text);

    if (mounted) {
      if (success) {
        context.go('/home');
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(auth.error ?? 'Login gagal'), backgroundColor: Colors.red),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();

    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: Form(
              key: _formKey,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  // Logo / Header
                  const Icon(Icons.local_hospital, size: 64, color: Color(0xFF1565C0)),
                  const SizedBox(height: 16),
                  const Text('BSI Clinic', style: TextStyle(fontSize: 28, fontWeight: FontWeight.bold)),
                  const Text('Selamat datang', style: TextStyle(color: Colors.grey)),
                  const SizedBox(height: 40),

                  // No. Rekam Medis
                  TextFormField(
                    controller: _mrnCtrl,
                    textCapitalization: TextCapitalization.characters,
                    decoration: const InputDecoration(
                      labelText: 'No. Rekam Medis',
                      hintText: 'BSI-JMB-2024-00001',
                      prefixIcon: Icon(Icons.badge_outlined),
                      border: OutlineInputBorder(),
                    ),
                    validator: (v) => (v == null || v.isEmpty) ? 'No. Rekam Medis wajib diisi' : null,
                  ),
                  const SizedBox(height: 16),

                  // Password
                  TextFormField(
                    controller: _passCtrl,
                    obscureText: _obscure,
                    decoration: InputDecoration(
                      labelText: 'Password',
                      prefixIcon: const Icon(Icons.lock_outline),
                      border: const OutlineInputBorder(),
                      suffixIcon: IconButton(
                        icon: Icon(_obscure ? Icons.visibility_off : Icons.visibility),
                        onPressed: () => setState(() => _obscure = !_obscure),
                      ),
                    ),
                    validator: (v) => (v == null || v.length < 6) ? 'Password minimal 6 karakter' : null,
                  ),
                  const SizedBox(height: 24),

                  // Login Button
                  SizedBox(
                    width: double.infinity,
                    height: 52,
                    child: ElevatedButton(
                      onPressed: auth.loading ? null : _login,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF1565C0),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                      ),
                      child: auth.loading
                          ? const CircularProgressIndicator(color: Colors.white, strokeWidth: 2)
                          : const Text('Masuk', style: TextStyle(fontSize: 16, color: Colors.white)),
                    ),
                  ),

                  const SizedBox(height: 16),
                  const Text(
                    'No. Rekam Medis dan password diberikan oleh staf BSI Clinic saat pendaftaran.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 12, color: Colors.grey),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
```

---

## `lib/features/booking/providers/booking_provider.dart`

```dart
import 'package:flutter/foundation.dart';
import '../data/booking_repository.dart';
import '../data/models/booking_model.dart';
import '../data/models/slot_model.dart';

class BookingProvider extends ChangeNotifier {
  final _repo = BookingRepository();

  List<SlotModel> _slots    = [];
  List<BookingModel> _bookings = [];
  bool _loading              = false;
  String? _error;

  List<SlotModel>    get slots    => _slots;
  List<BookingModel> get bookings => _bookings;
  bool               get loading  => _loading;
  String?            get error    => _error;

  Future<void> loadSlots({
    required int doctorId,
    required int branchId,
    required String date,
  }) async {
    _loading = true;
    _error   = null;
    notifyListeners();

    try {
      _slots = await _repo.getAvailableSlots(doctorId: doctorId, branchId: branchId, date: date);
    } catch (e) {
      _error = e.toString();
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<void> loadBookings() async {
    _loading = true;
    notifyListeners();
    try {
      _bookings = await _repo.getBookings();
    } catch (e) {
      _error = e.toString();
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<BookingModel?> createBooking(Map<String, dynamic> data) async {
    _loading = true;
    notifyListeners();
    try {
      final booking = await _repo.createBooking(data);
      _bookings.insert(0, booking);
      return booking;
    } catch (e) {
      _error = e.toString();
      return null;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }
}
```

---

## `lib/features/booking/data/booking_repository.dart`

```dart
import '../../../core/network/api_client.dart';
import '../../../core/constants/api_constants.dart';
import 'models/booking_model.dart';
import 'models/slot_model.dart';

class BookingRepository {
  final _dio = ApiClient.instance;

  Future<List<SlotModel>> getAvailableSlots({
    required int doctorId,
    required int branchId,
    required String date,
  }) async {
    final response = await _dio.get(
      ApiConstants.slotsAvailable,
      queryParameters: {
        'doctor_id': doctorId,
        'branch_id': branchId,
        'date':      date,
      },
    );
    final list = response.data['data'] as List;
    return list.map((e) => SlotModel.fromJson(e as Map<String, dynamic>)).toList();
  }

  Future<List<BookingModel>> getBookings() async {
    final response = await _dio.get(ApiConstants.bookings);
    final list = response.data['data']['data'] as List;
    return list.map((e) => BookingModel.fromJson(e as Map<String, dynamic>)).toList();
  }

  Future<BookingModel> createBooking(Map<String, dynamic> data) async {
    final response = await _dio.post(ApiConstants.bookings, data: data);
    return BookingModel.fromJson(response.data['data'] as Map<String, dynamic>);
  }

  Future<bool> cancelBooking(int id, String reason) async {
    final response = await _dio.put(
      '${ApiConstants.bookings}/$id/cancel',
      data: {'reason': reason},
    );
    return response.data['success'] as bool;
  }
}
```

---

## `lib/features/booking/data/models/slot_model.dart`

```dart
class SlotModel {
  final String start;
  final String end;
  final int duration;
  final String status; // available | booked | locked | blocked

  const SlotModel({
    required this.start,
    required this.end,
    required this.duration,
    required this.status,
  });

  factory SlotModel.fromJson(Map<String, dynamic> json) => SlotModel(
    start:    json['start'] as String,
    end:      json['end'] as String,
    duration: json['duration'] as int,
    status:   json['status'] as String,
  );

  bool get isAvailable => status == 'available';
}
```

---

## `lib/features/booking/data/models/booking_model.dart`

```dart
class BookingModel {
  final int    id;
  final String bookingCode;
  final String patientName;
  final String doctorName;
  final String branchName;
  final String serviceName;
  final String bookingDate;
  final String startTime;
  final String endTime;
  final String status;
  final String? notes;

  const BookingModel({
    required this.id,
    required this.bookingCode,
    required this.patientName,
    required this.doctorName,
    required this.branchName,
    required this.serviceName,
    required this.bookingDate,
    required this.startTime,
    required this.endTime,
    required this.status,
    this.notes,
  });

  factory BookingModel.fromJson(Map<String, dynamic> json) => BookingModel(
    id:          json['id'] as int,
    bookingCode: json['booking_code'] as String,
    patientName: json['patient']?['name'] ?? '',
    doctorName:  json['doctor']?['user']?['name'] ?? '',
    branchName:  json['branch']?['name'] ?? '',
    serviceName: json['service']?['name'] ?? '',
    bookingDate: json['booking_date'] as String,
    startTime:   json['start_time'] as String,
    endTime:     json['end_time'] as String,
    status:      json['status'] as String,
    notes:       json['notes'] as String?,
  );

  String get statusLabel => switch (status) {
    'pending'    => 'Menunggu',
    'confirmed'  => 'Dikonfirmasi',
    'checked_in' => 'Check-in',
    'completed'  => 'Selesai',
    'cancelled'  => 'Dibatalkan',
    'no_show'    => 'Tidak Hadir',
    _            => status,
  };
}
```

---

## `lib/shared/widgets/slot_grid_widget.dart`

```dart
import 'package:flutter/material.dart';
import '../../features/booking/data/models/slot_model.dart';

class SlotGridWidget extends StatelessWidget {
  final List<SlotModel> slots;
  final String? selectedSlot;
  final Function(SlotModel) onSlotTap;

  const SlotGridWidget({
    super.key,
    required this.slots,
    required this.onSlotTap,
    this.selectedSlot,
  });

  @override
  Widget build(BuildContext context) {
    if (slots.isEmpty) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(24),
          child: Text('Tidak ada slot tersedia untuk tanggal ini.', textAlign: TextAlign.center),
        ),
      );
    }

    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 3,
        childAspectRatio: 2.5,
        crossAxisSpacing: 8,
        mainAxisSpacing: 8,
      ),
      itemCount: slots.length,
      itemBuilder: (context, index) {
        final slot = slots[index];
        final isSelected = selectedSlot == slot.start;

        Color bgColor;
        Color textColor;
        bool enabled;

        switch (slot.status) {
          case 'available':
            bgColor   = isSelected ? const Color(0xFF1565C0) : const Color(0xFFE3F2FD);
            textColor = isSelected ? Colors.white : const Color(0xFF1565C0);
            enabled   = true;
          case 'booked':
            bgColor   = const Color(0xFFEF9A9A);
            textColor = const Color(0xFFC62828);
            enabled   = false;
          case 'locked':
            bgColor   = const Color(0xFFFFF9C4);
            textColor = const Color(0xFFF57F17);
            enabled   = false;
          default:
            bgColor   = Colors.grey.shade200;
            textColor = Colors.grey;
            enabled   = false;
        }

        return GestureDetector(
          onTap: enabled ? () => onSlotTap(slot) : null,
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 150),
            decoration: BoxDecoration(
              color:        bgColor,
              borderRadius: BorderRadius.circular(8),
              border:       isSelected ? Border.all(color: const Color(0xFF1565C0), width: 2) : null,
            ),
            child: Center(
              child: Text(
                slot.start.substring(0, 5),
                style: TextStyle(
                  fontWeight: FontWeight.w600,
                  color:      textColor,
                  fontSize:   13,
                ),
              ),
            ),
          ),
        );
      },
    );
  }
}
```

---

## `lib/core/theme/app_theme.dart`

```dart
import 'package:flutter/material.dart';

class AppTheme {
  static ThemeData get light => ThemeData(
    useMaterial3: true,
    colorScheme: ColorScheme.fromSeed(
      seedColor: const Color(0xFF1565C0),
      brightness: Brightness.light,
    ),
    fontFamily: 'Roboto',
    appBarTheme: const AppBarTheme(
      centerTitle: true,
      elevation: 0,
      backgroundColor: Color(0xFF1565C0),
      foregroundColor: Colors.white,
      titleTextStyle: TextStyle(
        fontSize: 18,
        fontWeight: FontWeight.w600,
        color: Colors.white,
      ),
    ),
    elevatedButtonTheme: ElevatedButtonThemeData(
      style: ElevatedButton.styleFrom(
        backgroundColor: const Color(0xFF1565C0),
        foregroundColor: Colors.white,
        minimumSize: const Size(double.infinity, 48),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
      ),
    ),
    inputDecorationTheme: InputDecorationTheme(
      border:            OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
      contentPadding:    const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
    ),
    cardTheme: CardTheme(
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
    ),
  );
}
```
