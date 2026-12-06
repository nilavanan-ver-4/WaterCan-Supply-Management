import 'package:flutter/material.dart';
import '../services/api_client.dart';

class CustomersScreen extends StatefulWidget {
  const CustomersScreen({super.key});

  @override
  State<CustomersScreen> createState() => _CustomersScreenState();
}

class _CustomersScreenState extends State<CustomersScreen> {
  List<Map<String, dynamic>> _customers = [];
  bool _loading = true;
  String _query = '';

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final q = <String, String?>{};
      if (_query.isNotEmpty) q['search'] = _query;
      final res = await ApiClient.instance.get('admin/customers', query: q);
      setState(() => _customers = (res['data'] as List).cast<Map<String, dynamic>>());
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

  Future<void> _openCustomer([Map<String, dynamic>? c]) async {
    final result = await Navigator.push<Map<String, dynamic>>(
      context,
      MaterialPageRoute(builder: (_) => _CustomerEditor(customer: c)),
    );
    if (result != null) _load();
  }

  Future<void> _toggleBlock(Map<String, dynamic> c) async {
    final blocked = (c['user_detail']?['is_blocked'] ?? 0) == 1;
    try {
      if (blocked) {
        await ApiClient.instance.post('admin/customers/${c['id']}/unblock', {});
      } else {
        await ApiClient.instance.post('admin/customers/${c['id']}/block', {'reason': 'Admin action'});
      }
      _load();
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.all(8),
          child: Row(
            children: [
              Expanded(
                child: TextField(
                  decoration: const InputDecoration(
                    hintText: 'Search name or phone',
                    prefixIcon: Icon(Icons.search),
                    border: OutlineInputBorder(),
                    isDense: true,
                  ),
                  onChanged: (v) {
                    setState(() => _query = v);
                    _load();
                  },
                ),
              ),
              const SizedBox(width: 8),
              ElevatedButton.icon(
                onPressed: () => _openCustomer(),
                icon: const Icon(Icons.add),
                label: const Text('Add'),
              ),
            ],
          ),
        ),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView.builder(
                    itemCount: _customers.length,
                    itemBuilder: (context, i) {
                      final c = _customers[i];
                      final detail = (c['user_detail'] ?? {}) as Map<String, dynamic>;
                      final blocked = (detail['is_blocked'] ?? 0) == 1;
                      return ListTile(
                        leading: CircleAvatar(child: Text((c['name'] ?? '?')[0])),
                        title: Text(c['name']?.toString() ?? ''),
                        subtitle: Text('${c['phone'] ?? '-'} • ${detail['area'] ?? '-'} • ₹${detail['outstanding_balance'] ?? 0}'),
                        trailing: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            IconButton(
                              icon: Icon(blocked ? Icons.lock_open : Icons.block,
                                  color: blocked ? Colors.green : Colors.red),
                              onPressed: () => _toggleBlock(c),
                            ),
                            const Icon(Icons.chevron_right),
                          ],
                        ),
                        onTap: () => _openCustomer(c),
                      );
                    },
                  ),
                ),
        ),
      ],
    );
  }
}

class _CustomerEditor extends StatefulWidget {
  final Map<String, dynamic>? customer;
  const _CustomerEditor({this.customer});

  @override
  State<_CustomerEditor> createState() => _CustomerEditorState();
}

class _CustomerEditorState extends State<_CustomerEditor> {
  final _nameCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _areaCtrl = TextEditingController();
  final _routeCtrl = TextEditingController();
  final _rateCtrl = TextEditingController();
  final _depositCtrl = TextEditingController();
  final _emptyCtrl = TextEditingController();
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    if (widget.customer != null) {
      final c = widget.customer!;
      final detail = (c['user_detail'] ?? {}) as Map<String, dynamic>;
      _nameCtrl.text = c['name']?.toString() ?? '';
      _phoneCtrl.text = c['phone']?.toString() ?? '';
      _areaCtrl.text = detail['area']?.toString() ?? '';
      _routeCtrl.text = detail['route']?.toString() ?? '';
      _rateCtrl.text = (detail['per_can_rate'] ?? 0).toString();
      _depositCtrl.text = (detail['deposit_amount'] ?? 0).toString();
      _emptyCtrl.text = (detail['empty_can_balance'] ?? 0).toString();
    }
  }

  Future<void> _save() async {
    setState(() => _saving = true);
    final body = {
      'name': _nameCtrl.text,
      'phone': _phoneCtrl.text,
      'area': _areaCtrl.text,
      'route': _routeCtrl.text,
      'per_can_rate': double.tryParse(_rateCtrl.text) ?? 0,
      'deposit_amount': double.tryParse(_depositCtrl.text) ?? 0,
      'empty_can_balance': int.tryParse(_emptyCtrl.text) ?? 0,
    };
    try {
      if (widget.customer == null) {
        await ApiClient.instance.post('admin/customers', body);
      } else {
        await ApiClient.instance.put('admin/customers/${widget.customer!['id']}', body);
      }
      Navigator.pop(context, body);
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(widget.customer == null ? 'New customer' : 'Edit customer')),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          TextField(
            controller: _nameCtrl,
            decoration: const InputDecoration(labelText: 'Name', border: OutlineInputBorder()),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _phoneCtrl,
            keyboardType: TextInputType.phone,
            decoration: const InputDecoration(labelText: 'Phone', border: OutlineInputBorder()),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _areaCtrl,
            decoration: const InputDecoration(labelText: 'Area', border: OutlineInputBorder()),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _routeCtrl,
            decoration: const InputDecoration(labelText: 'Route', border: OutlineInputBorder()),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _rateCtrl,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            decoration: const InputDecoration(labelText: 'Per-can rate (₹)', border: OutlineInputBorder()),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _depositCtrl,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            decoration: const InputDecoration(labelText: 'Deposit (₹)', border: OutlineInputBorder()),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _emptyCtrl,
            keyboardType: TextInputType.number,
            decoration: const InputDecoration(labelText: 'Empty cans balance', border: OutlineInputBorder()),
          ),
          const SizedBox(height: 24),
          ElevatedButton(
            onPressed: _saving ? null : _save,
            child: Text(_saving ? 'Saving…' : 'Save'),
          ),
        ],
      ),
    );
  }
}
