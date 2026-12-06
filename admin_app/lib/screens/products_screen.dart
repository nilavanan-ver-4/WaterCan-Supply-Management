import 'package:flutter/material.dart';
import '../services/api_client.dart';

class ProductsScreen extends StatefulWidget {
  const ProductsScreen({super.key});

  @override
  State<ProductsScreen> createState() => _ProductsScreenState();
}

class _ProductsScreenState extends State<ProductsScreen> {
  List<Map<String, dynamic>> _products = [];
  bool _loading = true;

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await ApiClient.instance.get('admin/products');
      setState(() => _products = (res['data'] as List).cast<Map<String, dynamic>>());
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

  Future<void> _openEditor([Map<String, dynamic>? product]) async {
    final result = await Navigator.push<Map<String, dynamic>>(
      context,
      MaterialPageRoute(builder: (_) => _ProductEditor(product: product)),
    );
    if (result != null) _load();
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const Center(child: CircularProgressIndicator());
    return RefreshIndicator(
      onRefresh: _load,
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(8),
            child: ElevatedButton.icon(
              onPressed: () => _openEditor(),
              icon: const Icon(Icons.add),
              label: const Text('Add product'),
            ),
          ),
          Expanded(
            child: ListView.builder(
              itemCount: _products.length,
              itemBuilder: (context, i) {
                final p = _products[i];
                return ListTile(
                  leading: const CircleAvatar(child: Icon(Icons.water_drop)),
                  title: Text(p['name']?.toString() ?? ''),
                  subtitle: Text(
                      '${p['unit'] ?? '-'} • Stock: ${p['quantity'] ?? 0} • ₹${p['selling_price'] ?? 0}'),
                  trailing: IconButton(
                    icon: const Icon(Icons.edit),
                    onPressed: () => _openEditor(p),
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}

class _ProductEditor extends StatefulWidget {
  final Map<String, dynamic>? product;
  const _ProductEditor({this.product});

  @override
  State<_ProductEditor> createState() => _ProductEditorState();
}

class _ProductEditorState extends State<_ProductEditor> {
  final _nameCtrl = TextEditingController();
  final _priceCtrl = TextEditingController();
  final _stockCtrl = TextEditingController();
  final _unitCtrl = TextEditingController(text: '20L');
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    if (widget.product != null) {
      final p = widget.product!;
      _nameCtrl.text = p['name']?.toString() ?? '';
      _priceCtrl.text = (p['selling_price'] ?? 0).toString();
      _stockCtrl.text = (p['quantity'] ?? 0).toString();
      _unitCtrl.text = p['unit']?.toString() ?? '20L';
    }
  }

  Future<void> _save() async {
    setState(() => _saving = true);
    final body = {
      'name': _nameCtrl.text,
      'selling_price': double.tryParse(_priceCtrl.text) ?? 0,
      'quantity': int.tryParse(_stockCtrl.text) ?? 0,
      'unit': _unitCtrl.text,
      'capacity_litres': _parseCapacity(_unitCtrl.text),
      'brand': 'Surya',
      'original_price': double.tryParse(_priceCtrl.text) ?? 0,
      'status': 0,
    };
    try {
      if (widget.product == null) {
        await ApiClient.instance.post('admin/products', body);
      } else {
        await ApiClient.instance.put('admin/products/${widget.product!['id']}', body);
      }
      Navigator.pop(context, body);
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  int _parseCapacity(String unit) {
    final m = RegExp(r'(\d+)').firstMatch(unit);
    return m != null ? int.tryParse(m.group(1)!) ?? 0 : 0;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(widget.product == null ? 'New product' : 'Edit product')),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          TextField(
            controller: _nameCtrl,
            decoration: const InputDecoration(labelText: 'Name', border: OutlineInputBorder()),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _unitCtrl,
            decoration: const InputDecoration(labelText: 'Unit (e.g. 20L, 1L)', border: OutlineInputBorder()),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _priceCtrl,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            decoration: const InputDecoration(labelText: 'Price (₹)', border: OutlineInputBorder()),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _stockCtrl,
            keyboardType: TextInputType.number,
            decoration: const InputDecoration(labelText: 'Stock', border: OutlineInputBorder()),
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
