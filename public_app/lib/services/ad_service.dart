import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:google_mobile_ads/google_mobile_ads.dart';
import 'package:flutter_dotenv/flutter_dotenv.dart';

class AdService extends ChangeNotifier {
  AdService._internal();
  static final AdService instance = AdService._internal();

  bool _initialized = false;
  bool _canShowAds = false;
  BannerAd? _cachedBanner;
  InterstitialAd? _cachedInterstitial;
  NativeAd? _cachedNative;

  bool get canShowAds => _canShowAds;

  // Test IDs from Google (never hardcode production IDs).
  static const _testAdMobAppIdAndroid = 'ca-app-pub-3940256099942544~3347511713';
  static const _testAdMobAppIdIos = 'ca-app-pub-3940256099942544~1458002511';
  static const _testBannerIdAndroid = 'ca-app-pub-3940256099942544/6300978111';
  static const _testBannerIdIos = 'ca-app-pub-3940256099942544/2934735716';
  static const _testInterstitialIdAndroid = 'ca-app-pub-3940256099942544/1033173712';
  static const _testInterstitialIdIos = 'ca-app-pub-3940256099942544/4411468910';
  static const _testNativeIdAndroid = 'ca-app-pub-3940256099942544/2247696110';
  static const _testNativeIdIos = 'ca-app-pub-3940256099942544/2934735716';

  String get _adMobAppId {
    if (kDebugMode) {
      return defaultTargetPlatform == TargetPlatform.android ? _testAdMobAppIdAndroid : _testAdMobAppIdIos;
    }
    return dotenv.env['ADMOB_APP_ID'] ?? '';
  }

  String get _bannerAdUnitId {
    if (kDebugMode) {
      return defaultTargetPlatform == TargetPlatform.android ? _testBannerIdAndroid : _testBannerIdIos;
    }
    return dotenv.env['ADMOB_BANNER_ID'] ?? '';
  }

  String get _interstitialAdUnitId {
    if (kDebugMode) {
      return defaultTargetPlatform == TargetPlatform.android ? _testInterstitialIdAndroid : _testInterstitialIdIos;
    }
    return dotenv.env['ADMOB_INTERSTITIAL_ID'] ?? '';
  }

  String get _nativeAdUnitId {
    if (kDebugMode) {
      return defaultTargetPlatform == TargetPlatform.android ? _testNativeIdAndroid : _testNativeIdIos;
    }
    return dotenv.env['ADMOB_NATIVE_ID'] ?? '';
  }

  Future<void> init() async {
    if (_initialized) return;
    if (_adMobAppId.isEmpty) {
      debugPrint('AdService: AdMob app ID not configured, ads disabled.');
      _initialized = true;
      return;
    }
    await MobileAds.instance.initialize();
    _initialized = true;
    _canShowAds = true;
    await _preloadInterstitial();
    await _preloadNative();
    notifyListeners();
  }

  Future<void> requestConsent() async {
    if (!_initialized) return;
    final params = RequestConfiguration(
      testDeviceIds: kDebugMode ? ['TEST-DEVICE-ID'] : [],
    );
    await MobileAds.instance.updateRequestConfiguration(params);
  }

  Widget buildBannerAd({required AdSize size, bool preload = true}) {
    if (!_canShowAds || _bannerAdUnitId.isEmpty) {
      return const SizedBox.shrink();
    }
    if (preload && _cachedBanner != null) {
      return AdWidget(ad: _cachedBanner!);
    }
    final banner = BannerAd(
      adUnitId: _bannerAdUnitId,
      size: size,
      request: const AdRequest(),
      listener: BannerAdListener(
        onAdLoaded: (ad) {
          _cachedBanner = ad as BannerAd;
          notifyListeners();
        },
        onAdFailedToLoad: (error) {
          debugPrint('Banner failed: $error');
          _cachedBanner = null;
        },
      ),
    );
    banner.load();
    return AdWidget(ad: banner);
  }

  Future<void> _preloadInterstitial() async {
    if (!_canShowAds || _interstitialAdUnitId.isEmpty) return;
    await InterstitialAd.load(
      adUnitId: _interstitialAdUnitId,
      request: const AdRequest(),
      adLoadCallback: InterstitialAdLoadCallback(
        onAdLoaded: (ad) {
          _cachedInterstitial = ad;
          debugPrint('Interstitial preloaded');
        },
        onAdFailedToLoad: (error) {
          debugPrint('Interstitial failed: $error');
          _cachedInterstitial = null;
        },
      ),
    );
  }

  Future<void> showInterstitial() async {
    if (_cachedInterstitial == null) {
      await _preloadInterstitial();
      if (_cachedInterstitial == null) return;
    }
    _cachedInterstitial!.fullScreenContentCallback = FullScreenContentCallback(
      onAdDismissedFullScreenContent: (ad) {
        _cachedInterstitial = null;
        _preloadInterstitial();
      },
      onAdFailedToShowFullScreenContent: (ad, error) {
        _cachedInterstitial = null;
      },
    );
    await _cachedInterstitial!.show();
  }

  Future<void> _preloadNative() async {
    if (!_canShowAds || _nativeAdUnitId.isEmpty) return;
    _cachedNative = NativeAd(
      adUnitId: _nativeAdUnitId,
      request: const AdRequest(),
      factoryId: 'listTile',
      listener: NativeAdListener(
        onAdLoaded: (ad) {
          _cachedNative = ad as NativeAd;
          debugPrint('Native ad loaded');
        },
        onAdFailedToLoad: (error) {
          debugPrint('Native failed: $error');
          _cachedNative = null;
        },
      ),
    );
    await _cachedNative!.load();
  }

  Widget? buildNativeAd() {
    if (!_canShowAds || _cachedNative == null) return null;
    return AdWidget(ad: _cachedNative!);
  }

  @override
  void dispose() {
    _cachedBanner?.dispose();
    _cachedInterstitial = null;
    _cachedNative?.dispose();
    super.dispose();
  }
}
