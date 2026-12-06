import 'package:flutter/material.dart';
import 'package:google_maps_flutter/google_maps_flutter.dart';
import '../services/api_client.dart';

class AddressEditScreen extends StatefulWidget {
  final Map<String, dynamic>? address;
  const AddressEditScreen({super.key, this.address});

  @override
  State<AddressEditScreen> createState() => _AddressEditScreenState();
}

class _AddressEditScreenState extends State<AddressEditScreen> {
  final _labelCtrl = TextEditingController();
  final _addressCtrl = TextEditingController();
  LatLng _pin = const LatLng(13.0827, 80.2707);
  bool _isDefault = false;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    if (widget.address != null) {
      _labelCtrl.text = widget.address!['label']?.toString() ?? '';
      _addressCtrl.text = widget.address!['address_line']?.toString() ?? '';
      final lat = widget.address!['lat'] as double?;
      final lng = widget.address!['lng'] as double?;
      if (lat != null && lng != null) _pin = LatLng(lat, lng);
      _isDefault = (widget.address!['is_default'] ?? 0) == 1;
    }
  }

  Future<void> _save() async {
    if (_labelCtrl.text.trim().isEmpty || _addressCtrl.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Label and address are required')),
      );
      return;
    }
    setState(() => _saving = true);
    final body = {
      'label': _labelCtrl.text.trim(),
      'address_line': _addressCtrl.text.trim(),
      'lat': _pin.latitude,
      'lng': _pin.longitude,
      'is_default': _isDefault,
    };
    try {
      if (widget.address == null) {
        await ApiClient.instance.post('addresses', body);
      } else {
        await ApiClient.instance.put('addresses/${widget.address!['id']}', body);
      }
      Navigator.pop(context);
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(widget.address == null ? 'Add Address' : 'Edit Address')),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          SizedBox(
            height: 250,
            child: GoogleMap(
              initialCameraPosition: CameraPosition(target: _pin, zoom: 13),
              markers: {Marker(markerId: const MarkerId('pin'), position: _pin)},
              onTap: (pos) => setState(() => _pin = pos),
            ),
          ),
          const SizedBox(height: 16),
          TextField(
            controller: _labelCtrl,
            decoration: const InputDecoration(
              labelText: 'Label (e.g. Home, Office)',
              border: OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _addressCtrl,
            decoration: const InputDecoration(
              labelText: 'Address',
              border: OutlineInputBorder(),
            ),
            maxLines: 3,
          ),
          const SizedBox(height: 12),
          SwitchListTile(
            title: const Text('Set as default address'),
            value: _isDefault,
            onChanged: (v) => setState(() => _isDefault = v),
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
