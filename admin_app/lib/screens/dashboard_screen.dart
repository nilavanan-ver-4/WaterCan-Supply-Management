import 'package:flutter/material.dart';
import '../services/api_client.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  Map<String, dynamic>? _data;
  bool _loading = true;
  String? _error;

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await ApiClient.instance.get('admin/dashboard');
      setState(() => _data = res['data'] as Map<String, dynamic>?);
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

  @override
  Widget build(BuildContext context) {
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(_error!, textAlign: TextAlign.center),
            const SizedBox(height: 12),
            ElevatedButton.icon(
              onPressed: _load,
              icon: const Icon(Icons.refresh),
              label: const Text('Retry'),
            ),
          ],
        ),
      );
    }
    final d = _data ?? {};
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          _StatCard(
            title: "Today's Orders",
            value: '${d['daily_orders'] ?? 0}',
            icon: Icons.receipt_long,
            color: Colors.blue,
          ),
          _StatCard(
            title: 'Cans Delivered Today',
            value: '${d['cans_delivered_today'] ?? 0}',
            icon: Icons.water_drop,
            color: Colors.lightBlue,
          ),
          _StatCard(
            title: 'Pending Deliveries',
            value: '${d['pending_deliveries'] ?? 0}',
            icon: Icons.pending,
            color: Colors.orange,
          ),
          _StatCard(
            title: "Today's Revenue",
            value: '₹${(d['revenue_today'] as num?)?.toStringAsFixed(2) ?? '0.00'}',
            icon: Icons.currency_rupee,
            color: Colors.green,
          ),
          _StatCard(
            title: 'Outstanding Balances',
            value: '₹${(d['outstanding_total'] as num?)?.toStringAsFixed(2) ?? '0.00'}',
            icon: Icons.account_balance_wallet,
            color: Colors.red,
          ),
        ],
      ),
    );
  }
}

class _StatCard extends StatelessWidget {
  final String title;
  final String value;
  final IconData icon;
  final Color color;

  const _StatCard({
    required this.title,
    required this.value,
    required this.icon,
    required this.color,
  });

  @override
  Widget build(BuildContext context) {
    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      child: ListTile(
        leading: CircleAvatar(
          backgroundColor: color.withOpacity(0.15),
          child: Icon(icon, color: color),
        ),
        title: Text(value, style: const TextStyle(fontSize: 22, fontWeight: FontWeight.bold)),
        subtitle: Text(title),
      ),
    );
  }
}
