import 'package:flutter/material.dart';
import 'package:google_mobile_ads/google_mobile_ads.dart';
import 'package:provider/provider.dart';
import '../services/ad_service.dart';
import '../services/api_client.dart';
import 'tracking_screen.dart';

class OrderHistoryScreen extends StatefulWidget {
  const OrderHistoryScreen({super.key});

  @override
  State<OrderHistoryScreen> createState() => _OrderHistoryScreenState();
}

class _OrderHistoryScreenState extends State<OrderHistoryScreen> {
  List<Map<String, dynamic>> _orders = [];
  bool _loading = true;
  String? _error;

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await ApiClient.instance.get('orders');
      setState(() => _orders = (res['data'] as List).cast<Map<String, dynamic>>());
    } catch (e) {
      setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _reorder(Map<String, dynamic> order) async {
    try {
      await ApiClient.instance.post('orders/${order['id']}/reorder', {});
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Reorder placed!')));
      _load();
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      onRefresh: _load,
      child: Column(
        children: [
          Consumer<AdService>(
            builder: (context, adService, _) {
              if (!adService.canShowAds) return const SizedBox.shrink();
              return Container(
                margin: const EdgeInsets.all(8),
                height: 50,
                alignment: Alignment.center,
                child: adService.buildBannerAd(size: AdSize.banner),
              );
            },
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(_error!),
                            const SizedBox(height: 8),
                            ElevatedButton(onPressed: _load, child: const Text('Retry')),
                          ],
                        ),
                      )
                    : ListView.builder(
                        padding: const EdgeInsets.all(12),
                        itemCount: _orders.length,
                        itemBuilder: (context, i) {
                          final o = _orders[i];
                          final status = o['status_message'] ?? 'Placed';
                          return Card(
                            margin: const EdgeInsets.only(bottom: 12),
                            child: ListTile(
                              leading: CircleAvatar(
                                backgroundColor: _statusColor(status).withOpacity(0.15),
                                child: Text('${o['total_cans'] ?? 0}',
                                    style: TextStyle(color: _statusColor(status))),
                              ),
                              title: Text(o['tracking_no']?.toString() ?? ''),
                              subtitle: Text(
                                  '${o['delivery_date'] ?? '-'} • ₹${o['total_amount'] ?? 0} • $status'),
                              trailing: PopupMenuButton<String>(
                                onSelected: (v) {
                                  if (v == 'track') {
                                    Navigator.push(
                                      context,
                                      MaterialPageRoute(
                                        builder: (_) => TrackingScreen(orderId: o['id'] as int),
                                      ),
                                    );
                                  } else if (v == 'reorder') {
                                    _reorder(o);
                                  }
                                },
                                itemBuilder: (context) => [
                                  const PopupMenuItem(value: 'track', child: Text('Track')),
                                  const PopupMenuItem(value: 'reorder', child: Text('Reorder')),
                                ],
                              ),
                            ),
                          );
                        },
                      ),
          ),
        ],
      ),
    );
  }

  Color _statusColor(String s) {
    switch (s) {
      case 'Placed':
        return Colors.blue;
      case 'Confirmed':
        return Colors.teal;
      case 'Out for Delivery':
        return Colors.orange;
      case 'Delivered':
        return Colors.green;
      case 'Cancelled':
        return Colors.red;
      default:
        return Colors.grey;
    }
  }
}
