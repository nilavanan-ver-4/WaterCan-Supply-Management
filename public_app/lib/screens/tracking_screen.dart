import 'dart:async';
import 'package:flutter/material.dart';
import 'package:google_maps_flutter/google_maps_flutter.dart';
import '../services/api_client.dart';

class TrackingScreen extends StatefulWidget {
  final int orderId;
  const TrackingScreen({super.key, required this.orderId});

  @override
  State<TrackingScreen> createState() => _TrackingScreenState();
}

class _TrackingScreenState extends State<TrackingScreen> {
  Map<String, dynamic>? _order;
  bool _loading = true;
  String? _error;
  Timer? _pollTimer;

  @override
  void initState() {
    super.initState();
    _load();
    _pollTimer = Timer.periodic(const Duration(seconds: 15), (_) => _load());
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    super.dispose();
  }

  Future<void> _load() async {
    try {
      final res = await ApiClient.instance.get('orders/${widget.orderId}/tracking');
      setState(() {
        _order = res['data'] as Map<String, dynamic>?;
        _loading = false;
      });
    } catch (e) {
      setState(() {
        _error = e.toString();
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const Scaffold(body: Center(child: CircularProgressIndicator()));
    if (_error != null) {
      return Scaffold(
        body: Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(_error!),
              const SizedBox(height: 8),
              ElevatedButton(onPressed: _load, child: const Text('Retry')),
            ],
          ),
        ),
      );
    }
    final o = _order ?? {};
    final status = o['status']?.toString() ?? 'Placed';
    final deliveryLocation = o['delivery_location'] as Map<String, dynamic>?;
    final lat = deliveryLocation?['lat'] as double?;
    final lng = deliveryLocation?['lng'] as double?;
    final eta = deliveryLocation?['eta_minutes'] as int?;

    return Scaffold(
      appBar: AppBar(title: Text(o['tracking_no']?.toString() ?? 'Tracking')),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(status,
                        style: const TextStyle(fontSize: 24, fontWeight: FontWeight.bold)),
                    const SizedBox(height: 8),
                    Text('${o['total_cans'] ?? 0} cans • ₹${o['total_amount'] ?? 0}'),
                    if (eta != null) ...[
                      const SizedBox(height: 8),
                      Text('ETA: $eta minutes',
                          style: const TextStyle(color: Colors.blue, fontWeight: FontWeight.bold)),
                    ],
                  ],
                ),
              ),
            ),
            const SizedBox(height: 16),
            if (lat != null && lng != null)
              SizedBox(
                height: 300,
                child: GoogleMap(
                  initialCameraPosition: CameraPosition(target: LatLng(lat, lng), zoom: 14),
                  markers: {
                    Marker(
                      markerId: const MarkerId('delivery'),
                      position: LatLng(lat, lng),
                      infoWindow: const InfoWindow(title: 'Delivery person'),
                    ),
                  },
                ),
              ),
            const SizedBox(height: 16),
            const Text('Status timeline', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
            const SizedBox(height: 8),
            _StatusTimeline(status: status),
          ],
        ),
      ),
    );
  }
}

class _StatusTimeline extends StatelessWidget {
  final String status;
  const _StatusTimeline({required this.status});

  @override
  Widget build(BuildContext context) {
    final steps = ['Placed', 'Confirmed', 'Out for Delivery', 'Delivered'];
    final currentIndex = steps.indexOf(status);
    return Column(
      children: List.generate(steps.length, (i) {
        final isActive = i <= currentIndex;
        final isComplete = i < currentIndex;
        return Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Column(
              children: [
                CircleAvatar(
                  radius: 12,
                  backgroundColor: isActive ? Colors.blue : Colors.grey.shade300,
                  child: Icon(
                    isComplete ? Icons.check : Icons.circle,
                    size: 14,
                    color: Colors.white,
                  ),
                ),
                if (i < steps.length - 1)
                  Container(
                    width: 2,
                    height: 40,
                    color: isComplete ? Colors.blue : Colors.grey.shade300,
                  ),
              ],
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Padding(
                padding: const EdgeInsets.only(top: 4, bottom: 24),
                child: Text(
                  steps[i],
                  style: TextStyle(
                    fontWeight: isActive ? FontWeight.bold : FontWeight.normal,
                    color: isActive ? Colors.black : Colors.grey,
                  ),
                ),
              ),
            ),
          ],
        );
      }),
    );
  }
}
