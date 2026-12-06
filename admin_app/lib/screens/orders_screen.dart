import 'package:flutter/material.dart';
import '../services/api_client.dart';
import '../models/order.dart';
import 'order_detail_screen.dart';

class OrdersScreen extends StatefulWidget {
  const OrdersScreen({super.key});

  @override
  State<OrdersScreen> createState() => _OrdersScreenState();
}

class _OrdersScreenState extends State<OrdersScreen> {
  List<Order> _orders = [];
  bool _loading = true;
  String? _error;
  String _status = '';
  String _date = '';

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final query = <String, String?>{};
      if (_status.isNotEmpty) query['status'] = _status;
      if (_date.isNotEmpty) query['date'] = _date;
      final res = await ApiClient.instance.get('admin/orders', query: query);
      final list = (res['data'] as List).cast<Map<String, dynamic>>();
      setState(() => _orders = list.map((e) => Order.fromJson(e)).toList());
    } catch (e) {
      setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  void initState() {
    super.initState();
    _load();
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

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.all(12),
          child: Row(
            children: [
              Expanded(
                child: DropdownButtonFormField<String>(
                  decoration: const InputDecoration(
                    labelText: 'Status',
                    border: OutlineInputBorder(),
                    isDense: true,
                  ),
                  value: _status.isEmpty ? null : _status,
                  items: const [
                    DropdownMenuItem(value: '', child: Text('All')),
                    DropdownMenuItem(value: 'Placed', child: Text('Placed')),
                    DropdownMenuItem(value: 'Confirmed', child: Text('Confirmed')),
                    DropdownMenuItem(value: 'Out for Delivery', child: Text('Out for Delivery')),
                    DropdownMenuItem(value: 'Delivered', child: Text('Delivered')),
                    DropdownMenuItem(value: 'Cancelled', child: Text('Cancelled')),
                  ],
                  onChanged: (v) {
                    setState(() => _status = v ?? '');
                    _load();
                  },
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: TextField(
                  decoration: const InputDecoration(
                    labelText: 'Date (YYYY-MM-DD)',
                    border: OutlineInputBorder(),
                    isDense: true,
                  ),
                  controller: TextEditingController(text: _date),
                  onSubmitted: (v) {
                    setState(() => _date = v);
                    _load();
                  },
                ),
              ),
            ],
          ),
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
                  : RefreshIndicator(
                      onRefresh: _load,
                      child: ListView.builder(
                        itemCount: _orders.length,
                        itemBuilder: (context, i) {
                          final o = _orders[i];
                          return ListTile(
                            leading: CircleAvatar(
                              backgroundColor: _statusColor(o.status).withOpacity(0.15),
                              child: Text('${o.totalCans}',
                                  style: TextStyle(
                                      color: _statusColor(o.status), fontWeight: FontWeight.bold)),
                            ),
                            title: Text(o.customerName),
                            subtitle: Text(
                                '${o.trackingNo} • ${o.area ?? '—'} • ${o.deliveryDate ?? ''} ${o.slotName != null ? '(${o.slotName})' : ''}'),
                            trailing: Column(
                              mainAxisAlignment: MainAxisAlignment.center,
                              crossAxisAlignment: CrossAxisAlignment.end,
                              children: [
                                Chip(
                                  label: Text(o.status, style: const TextStyle(fontSize: 12)),
                                  backgroundColor: _statusColor(o.status).withOpacity(0.15),
                                ),
                                Text('₹${o.totalAmount.toStringAsFixed(0)}'),
                              ],
                            ),
                            onTap: () {
                              Navigator.push(context,
                                  MaterialPageRoute(builder: (_) => OrderDetailScreen(order: o)));
                            },
                          );
                        },
                      ),
                    ),
        ),
      ],
    );
  }
}
