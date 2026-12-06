import 'package:flutter/material.dart';
import '../services/api_client.dart';
import '../models/order.dart';

class OrderDetailScreen extends StatefulWidget {
  final Order order;
  const OrderDetailScreen({super.key, required this.order});

  @override
  State<OrderDetailScreen> createState() => _OrderDetailScreenState();
}

class _OrderDetailScreenState extends State<OrderDetailScreen> {
  bool _loading = false;

  static const _statuses = ['Placed', 'Confirmed', 'Out for Delivery', 'Delivered', 'Cancelled'];

  Future<void> _changeStatus(String status) async {
    setState(() => _loading = true);
    try {
      await ApiClient.instance.put('admin/orders/${widget.order.id}/status', {'status': status});
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Status → $status')));
      Navigator.pop(context, true);
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _assignStaff() async {
    final res = await ApiClient.instance.get('admin/orders', query: {'date': ''});
    final staffList = <Map<String, dynamic>>[];
    try {
      final staffRes = await ApiClient.instance.get('admin/customers', query: {'role': '2'});
      staffList.addAll((staffRes['data'] as List).cast<Map<String, dynamic>>());
    } catch (_) {}
    if (staffList.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('No staff found')));
      return;
    }

    final selected = await showDialog<Map<String, dynamic>>(
      context: context,
      builder: (ctx) => SimpleDialog(
        title: 'Assign to delivery staff',
        children: staffList.map((s) {
          return SimpleDialogOption(
            value: s,
            onPressed: () => Navigator.pop(ctx, s),
            child: Text('${s['name']} (${s['phone'] ?? '-'})'),
          );
        }).toList(),
      ),
    );
    if (selected == null) return;
    try {
      await ApiClient.instance.put(
          'admin/orders/${widget.order.id}/assign', {'delivery_staff_id': selected['id']});
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text('Assigned to ${selected['name']}')));
      Navigator.pop(context, true);
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _recordPayment() async {
    final modeCtrl = TextEditingController(text: 'cash');
    final amountCtrl = TextEditingController(text: widget.order.totalAmount.toStringAsFixed(2));
    final note = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Record payment'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            DropdownButtonFormField<String>(
              value: 'cash',
              decoration: const InputDecoration(labelText: 'Mode'),
              items: const [
                DropdownMenuItem(value: 'cash', child: Text('Cash')),
                DropdownMenuItem(value: 'upi', child: Text('UPI')),
              ],
              onChanged: (v) => modeCtrl.text = v ?? 'cash',
            ),
            TextField(
              controller: amountCtrl,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              decoration: const InputDecoration(labelText: 'Amount (₹)'),
            ),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
          TextButton(
            onPressed: () => Navigator.pop(ctx, 'ok'),
            child: const Text('Save'),
          ),
        ],
      ),
    );
    if (note == null) return;
    try {
      await ApiClient.instance.post('admin/orders/${widget.order.id}/payments', {
        'mode': modeCtrl.text,
        'amount': double.tryParse(amountCtrl.text) ?? 0,
      });
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Payment recorded')));
      Navigator.pop(context, true);
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    final o = widget.order;
    return Scaffold(
      appBar: AppBar(title: Text(o.trackingNo)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          ListTile(
            leading: const Icon(Icons.person),
            title: Text(o.customerName),
            subtitle: Text(o.phone),
          ),
          ListTile(
            leading: const Icon(Icons.location_on),
            title: Text(o.area ?? 'Address'),
            subtitle: Text(o.address ?? ''),
          ),
          ListTile(
            leading: const Icon(Icons.water_drop),
            title: Text('${o.totalCans} cans'),
            subtitle: Text('₹${o.totalAmount.toStringAsFixed(2)} • ${o.paymentMode}'),
          ),
          ListTile(
            leading: const Icon(Icons.calendar_today),
            title: Text(o.deliveryDate ?? 'No date'),
            subtitle: Text(o.slotName ?? 'No slot'),
          ),
          ListTile(
            leading: const Icon(Icons.delivery_dining),
            title: Text(o.deliveryStaffName ?? 'Unassigned'),
            subtitle: const Text('Delivery staff'),
          ),
          Card(
            margin: const EdgeInsets.only(top: 16),
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text('Status: ${o.status}',
                      style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                  const SizedBox(height: 12),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: _statuses.map((s) {
                      return ElevatedButton(
                        onPressed: _loading || s == o.status ? null : () => _changeStatus(s),
                        child: Text(s),
                      );
                    }).toList(),
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: _loading ? null : _assignStaff,
                          icon: const Icon(Icons.assignment_ind),
                          label: const Text('Assign staff'),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: _loading ? null : _recordPayment,
                          icon: const Icon(Icons.currency_rupee),
                          label: const Text('Payment'),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
