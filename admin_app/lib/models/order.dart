class Order {
  final int id;
  final String trackingNo;
  final String customerName;
  final String phone;
  final String status;
  final String? deliveryDate;
  final int? slotId;
  final String? slotName;
  final String paymentMode;
  final double totalAmount;
  final int totalCans;
  final int? deliveryStaffId;
  final String? deliveryStaffName;
  final String? address;
  final String? area;

  Order.fromJson(Map<String, dynamic> json)
      : id = json['id'] as int,
        trackingNo = json['tracking_no'] as String? ?? '',
        customerName = (json['customer']?['name'] as String?) ?? json['fullname'] as String? ?? '',
        phone = json['phone'] as String? ?? '',
        status = json['status_message'] as String? ?? 'Placed',
        deliveryDate = json['delivery_date'] as String?,
        slotId = json['slot_id'] as int?,
        slotName = json['slot']?['name'] as String?,
        paymentMode = json['payment_mode'] as String? ?? 'cash',
        totalAmount = (json['total_amount'] as num?)?.toDouble() ?? 0,
        totalCans = json['total_cans'] as int? ?? 0,
        deliveryStaffId = json['delivery_staff_id'] as int?,
        deliveryStaffName = json['delivery_staff']?['name'] as String?,
        address = json['address'] as String?,
        area = json['address_data']?['area'] as String?;
}
