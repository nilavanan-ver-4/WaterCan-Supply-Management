import 'dart:async';
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import '../services/api_client.dart';
import '../models/order.dart';

class DeliveryScreen extends StatefulWidget {
  const DeliveryScreen({super.key});

  @override
  State<DeliveryScreen> createState() => _DeliveryScreenState();
}

class _DeliveryScreenState extends State<DeliveryScreen> {
  List<Order> _orders = [];
  bool _loading = true;
  bool _tracking = false;
  StreamSubscription<Position>? _positionSub;

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await ApiClient.instance.get('delivery/orders');
      setState(() => _orders = (res['data'] as List).cast<Map<String, dynamic>>().map((e) => Order.fromJson(e)).toList());
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _positionSub?.cancel();
    super.dispose();
  }

  Future<void> _updateStatus(Order o, String status) async {
    try {
      await ApiClient.instance.put('admin/orders/${o.id}/status', {'status': status});
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('${o.trackingNo} → $status')));
      _load();
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _toggleLiveLocation() async {
    if (_tracking) {
      _positionSub?.cancel();
      setState(() => _tracking = false);
      return;
    }

    final perm = await Geolocator.checkPermission();
    final granted = perm == LocationPermission.always || perm == LocationPermission.whileInUse;
    if (!granted) {
      final req = await Geolocator.requestPermission();
      if (req == LocationPermission.denied || req == LocationPermission.deniedForever) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Location permission denied')));
        return;
      }
    }

    setState(() => _tracking = true);
    _positionSub = Geolocator.getPositionStream(
      locationSettings: const LocationSettings(accuracy: LocationAccuracy.high, distanceFilter: 25),
    ).listen((pos) async {
      try {
        await ApiClient.instance.post('delivery/orders/location', {
          'lat': pos.latitude,
          'lng': pos.longitude,
        });
      } catch (_) {}
    });
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Card(
          margin: const EdgeInsets.all(12),
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Row(
              children: [
                Expanded(
                  child: Text(
                    _tracking ? 'Live location ON' : 'Live location OFF',
                    style: TextStyle(
                        fontWeight: FontWeight.bold,
                        color: _tracking ? Colors.green : Colors.grey),
                  ),
                ),
                ElevatedButton.icon(
                  onPressed: _toggleLiveLocation,
                  icon: Icon(_tracking ? Icons.stop : Icons.play_arrow),
                  label: Text(_tracking ? 'Stop' : 'Start tracking'),
                ),
              ],
            ),
          ),
        ),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView.builder(
                    itemCount: _orders.length,
                    itemBuilder: (context, i) {
                      final o = _orders[i];
                      return ListTile(
                        title: Text('${o.customerName} — ${o.trackingNo}'),
                        subtitle: Text('${o.address ?? ''} • ${o.totalCans} cans'),
                        trailing: DropdownButton<String>(
                          value: _statuses.contains(o.status) ? o.status : null,
                          items: _statuses.map((s) => DropdownMenuItem(value: s, child: Text(s))).toList(),
                          onChanged: (s) {
                            if (s != null && s != o.status) _updateStatus(o, s);
                          },
                        ),
                      );
                    },
                  ),
                ),
        ),
      ],
    );
  }

  static const _statuses = ['Placed', 'Confirmed', 'Out for Delivery', 'Delivered', 'Cancelled'];
}
