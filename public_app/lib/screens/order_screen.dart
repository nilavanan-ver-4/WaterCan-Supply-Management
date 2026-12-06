import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../services/ad_service.dart';
import '../services/api_client.dart';

class OrderScreen extends StatefulWidget {
  final Map<String, dynamic> product;
  const OrderScreen({super.key, required this.product});

  @override
  State<OrderScreen> createState() => _OrderScreenState();
}

class _OrderScreenState extends State<OrderScreen> {
  final _qtyCtrl = TextEditingController(text: '1');
  String? _deliveryDate;
  int? _slotId;
  int? _addressId;
  List<Map<String, dynamic>> _slots = [];
  List<Map<String, dynamic>> _addresses = [];
  Map<String, dynamic>? _limits;
  bool _loading = true;
  bool _submitting = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _loadInitial();
  }

  Future<void> _loadInitial() async {
    try {
      final slotsRes = await ApiClient.instance.get('slots');
      final addressesRes = await ApiClient.instance.get('addresses');
      final limitsRes = await ApiClient.instance.get('orders/limits');
      setState(() {
        _slots = (slotsRes['data'] as List).cast<Map<String, dynamic>>();
        _addresses = (addressesRes['data'] as List).cast<Map<String, dynamic>>();
        _limits = limitsRes['data'] as Map<String, dynamic>?;
        _loading = false;
      });
    } catch (e) {
      setState(() {
        _error = e.toString();
        _loading = false;
      });
    }
  }

  Future<void> _submitOrder() async {
    final qty = int.tryParse(_qtyCtrl.text) ?? 0;
    if (qty <= 0) {
      setState(() => _error = 'Quantity must be at least 1.');
      return;
    }
    if (_deliveryDate == null) {
      setState(() => _error = 'Select a delivery date.');
      return;
    }
    if (_slotId == null) {
      setState(() => _error = 'Select a delivery slot.');
      return;
    }
    if (_addressId == null) {
      setState(() => _error = 'Select a delivery address.');
      return;
    }
    setState(() {
      _submitting = true;
      _error = null;
    });
    try {
      await ApiClient.instance.post('orders', {
        'product_id': widget.product['id'],
        'quantity': qty,
        'delivery_date': _deliveryDate,
        'slot_id': _slotId,
        'address_id': _addressId,
      });
      await context.read<AdService>().showInterstitial();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Order placed!')));
        Navigator.pop(context);
      }
    } catch (e) {
      setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text('Order ${widget.product['name']}')),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Card(
                  child: ListTile(
                    leading: const Icon(Icons.water_drop),
                    title: Text(widget.product['name']?.toString() ?? ''),
                    subtitle: Text('₹${widget.product['selling_price'] ?? 0}'),
                  ),
                ),
                const SizedBox(height: 16),
                TextField(
                  controller: _qtyCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(
                    labelText: 'Quantity',
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 16),
                const Text('Delivery date', style: TextStyle(fontWeight: FontWeight.bold)),
                const SizedBox(height: 8),
                ListTile(
                  leading: const Icon(Icons.calendar_today),
                  title: Text(_deliveryDate ?? 'Select date'),
                  onTap: () async {
                    final date = await showDatePicker(
                      context: context,
                      initialDate: DateTime.now().add(const Duration(days: 1)),
                      firstDate: DateTime.now(),
                      lastDate: DateTime.now().add(const Duration(days: 30)),
                    );
                    if (date != null) {
                      setState(() => _deliveryDate = '${date.year}-${date.month.toString().padLeft(2, '0')}-${date.day.toString().padLeft(2, '0')}');
                    }
                  },
                ),
                const SizedBox(height: 16),
                const Text('Delivery slot', style: TextStyle(fontWeight: FontWeight.bold)),
                const SizedBox(height: 8),
                ..._slots.map((s) {
                  return RadioListTile<int>(
                    title: Text(s['name']?.toString() ?? ''),
                    subtitle: Text('${s['start_time']} - ${s['end_time']}'),
                    value: s['id'] as int,
                    groupValue: _slotId,
                    onChanged: (v) => setState(() => _slotId = v),
                  );
                }),
                const SizedBox(height: 16),
                const Text('Delivery address', style: TextStyle(fontWeight: FontWeight.bold)),
                const SizedBox(height: 8),
                ..._addresses.map((a) {
                  return RadioListTile<int>(
                    title: Text(a['label']?.toString() ?? 'Address'),
                    subtitle: Text(a['address_line']?.toString() ?? ''),
                    value: a['id'] as int,
                    groupValue: _addressId,
                    onChanged: (v) => setState(() => _addressId = v),
                  );
                }),
                if (_addresses.isEmpty)
                  const Padding(
                    padding: EdgeInsets.all(8),
                    child: Text('No addresses. Add one in Profile.', style: TextStyle(color: Colors.grey)),
                  ),
                if (_error != null) ...[
                  const SizedBox(height: 16),
                  Text(_error!, style: const TextStyle(color: Colors.red)),
                ],
                const SizedBox(height: 24),
                ElevatedButton(
                  onPressed: _submitting ? null : _submitOrder,
                  child: Text(_submitting ? 'Placing…' : 'Place Order'),
                ),
              ],
            ),
    );
  }
}
