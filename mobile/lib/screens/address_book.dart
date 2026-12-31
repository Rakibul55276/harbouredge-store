import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api/api_client.dart';
import '../l10n/strings.dart';
import '../models/models.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/delivery_location.dart';

/// Normalises a Saudi mobile number the same way the server does (Arabic digits, spaces, dashes).
String normalisePhone(String value) {
  const arabic = '٠١٢٣٤٥٦٧٨٩';
  final buffer = StringBuffer();
  for (final ch in value.split('')) {
    final i = arabic.indexOf(ch);
    buffer.write(i >= 0 ? '$i' : ch);
  }
  return buffer.toString().replaceAll(RegExp(r'[\s\-()]'), '');
}

final _phonePattern = RegExp(r'^(?:\+?966|0)5\d{8}$');

/// Icon for an address label.
IconData addressIcon(String label) => switch (label) {
  'home' => Icons.home_rounded,
  'office' => Icons.business_rounded,
  _ => Icons.place_rounded,
};

/// What a saved address is called on cards: Home, Office, or the customer's own name for the place.
String addressTitle(BuildContext context, SavedAddress address) {
  if (address.label == 'other' && address.labelName.trim().isNotEmpty) return address.labelName.trim();
  return context.t('ab.${address.label}');
}

/// A saved address on a card, with its label, who receives it and where.
class AddressCard extends StatelessWidget {
  const AddressCard({super.key, required this.address, this.selected = false, this.onTap, this.onEdit, this.trailing});

  final SavedAddress address;
  final bool selected;
  final VoidCallback? onTap;
  final VoidCallback? onEdit;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    final region = saudiRegions.where((r) => r.code == address.state).firstOrNull;
    final locale = context.watch<AppState>().locale;
    return Material(
      color: selected ? Brand.amberSoft : Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(color: selected ? Brand.amberDeep : Brand.line, width: selected ? 1.6 : 1),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(12, 12, 4, 12),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (onTap != null)
                Padding(
                  padding: const EdgeInsetsDirectional.only(end: 8, top: 2),
                  child: Icon(
                    selected ? Icons.radio_button_checked_rounded : Icons.radio_button_off_rounded,
                    color: selected ? Brand.navy : Brand.grey,
                  ),
                ),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Wrap(
                      spacing: 6,
                      runSpacing: 4,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      children: [
                        Icon(addressIcon(address.label), size: 18, color: Brand.navy),
                        Text(
                          addressTitle(context, address),
                          style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
                        ),
                        if (address.isDefault)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                            decoration: BoxDecoration(color: Brand.surface, borderRadius: BorderRadius.circular(20)),
                            child: Text(
                              context.t('ab.default'),
                              style: const TextStyle(fontSize: 11, color: Brand.grey),
                            ),
                          ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(address.fullName, style: const TextStyle(fontWeight: FontWeight.w600)),
                    const SizedBox(height: 2),
                    Text(
                      [
                        address.summary,
                        region?.label(locale),
                      ].whereType<String>().where((v) => v.isNotEmpty).join(', '),
                      style: const TextStyle(color: Brand.grey, fontSize: 13),
                    ),
                    const SizedBox(height: 2),
                    Text(address.phone, style: const TextStyle(color: Brand.grey, fontSize: 13)),
                    if (address.shortAddress.isNotEmpty || address.hasSpot)
                      Padding(
                        padding: const EdgeInsets.only(top: 6),
                        child: Wrap(
                          spacing: 10,
                          children: [
                            if (address.hasSpot)
                              Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  const Icon(Icons.my_location_rounded, size: 14, color: Brand.green),
                                  const SizedBox(width: 4),
                                  Text(
                                    context.t('ab.pinSet'),
                                    style: const TextStyle(fontSize: 12, color: Brand.green),
                                  ),
                                ],
                              ),
                            if (address.shortAddress.isNotEmpty)
                              Text(
                                '${context.t('na.short')}: ${address.shortAddress}',
                                style: const TextStyle(fontSize: 12, color: Brand.grey),
                              ),
                          ],
                        ),
                      ),
                  ],
                ),
              ),
              if (onEdit != null)
                IconButton(
                  tooltip: context.t('ab.edit'),
                  icon: const Icon(Icons.edit_outlined, size: 20),
                  onPressed: onEdit,
                ),
              ?trailing,
            ],
          ),
        ),
      ),
    );
  }
}

/// Opens the address form; returns the address once saved, or null.
Future<SavedAddress?> editAddress(BuildContext context, {SavedAddress? address, String? suggestedLabel}) =>
    Navigator.of(context).push<SavedAddress>(
      MaterialPageRoute(
        builder: (_) => AddressFormScreen(address: address, suggestedLabel: suggestedLabel),
      ),
    );

/// Add or change a delivery address: who receives it, where (GPS pin, National Address, region, city),
/// and what to call it.
class AddressFormScreen extends StatefulWidget {
  const AddressFormScreen({super.key, this.address, this.suggestedLabel});

  final SavedAddress? address;
  final String? suggestedLabel;

  @override
  State<AddressFormScreen> createState() => _AddressFormScreenState();
}

class _AddressFormScreenState extends State<AddressFormScreen> {
  final _form = GlobalKey<FormState>();
  final _first = TextEditingController();
  final _last = TextEditingController();
  final _email = TextEditingController();
  final _company = TextEditingController();
  final _street = TextEditingController();
  final _city = TextEditingController();
  final _postcode = TextEditingController();
  final _phone = TextEditingController();
  final _placeName = TextEditingController();
  final _shortAddress = TextEditingController();
  final _building = TextEditingController();
  final _additional = TextEditingController();

  String _label = 'home';
  String? _region;
  int _fillTick = 0;
  bool _isDefault = false;
  double? _lat;
  double? _lng;
  double? _accuracy;
  bool _confirmed = false;

  bool _busy = false;
  bool _locating = false;
  bool _findingShort = false;
  String? _note;
  bool _noteError = false;

  bool get _editing => (widget.address?.id ?? 0) > 0;

  @override
  void initState() {
    super.initState();
    final a = widget.address;
    final customer = context.read<AppState>().customer;
    if (a != null) {
      _label = a.label;
      _placeName.text = a.labelName;
      _first.text = a.firstName;
      _last.text = a.lastName;
      _email.text = a.email;
      _company.text = a.company;
      _street.text = a.street;
      _region = saudiRegions.any((r) => r.code == a.state) ? a.state : null;
      _city.text = a.city;
      _postcode.text = a.postcode;
      _phone.text = a.phone;
      _isDefault = a.isDefault;
      _lat = a.lat;
      _lng = a.lng;
      _accuracy = a.accuracy;
      _confirmed = a.confirmed;
      _shortAddress.text = a.shortAddress;
      _building.text = a.building;
      _additional.text = a.additional;
    } else {
      _label = widget.suggestedLabel ?? 'home';
      if (customer != null) {
        _first.text = customer.firstName;
        _last.text = customer.lastName;
        _email.text = customer.email;
        _phone.text = customer.phone ?? '';
      }
    }
  }

  @override
  void dispose() {
    for (final c in [
      _first,
      _last,
      _email,
      _company,
      _street,
      _city,
      _postcode,
      _phone,
      _placeName,
      _shortAddress,
      _building,
      _additional,
    ]) {
      c.dispose();
    }
    super.dispose();
  }

  String? _required(String? v) => (v == null || v.trim().isEmpty) ? context.tr('checkout.required') : null;

  void _say(String message, {bool error = false}) {
    if (!mounted) return;
    setState(() {
      _note = message;
      _noteError = error;
    });
  }

  void _fill(Map<String, dynamic> place, {String? street}) {
    setState(() {
      final line = street ?? [place['street'], place['district']].where((v) => v != null && '$v'.isNotEmpty).join(', ');
      if (line.isNotEmpty) _street.text = line;
      if (saudiRegions.any((r) => r.code == place['state'])) _region = place['state'] as String;
      if ('${place['city'] ?? ''}'.isNotEmpty) _city.text = '${place['city']}';
      if ('${place['postcode'] ?? ''}'.isNotEmpty) _postcode.text = '${place['postcode']}';
      _fillTick++;
    });
  }

  Future<void> _useLocation() async {
    final app = context.read<AppState>();
    setState(() {
      _locating = true;
      _note = null;
    });
    try {
      final spot = await pickDeliverySpot(context);
      if (spot == null || !mounted) return;
      setState(() {
        _lat = spot.lat;
        _lng = spot.lng;
        _accuracy = spot.accuracy;
        _confirmed = spot.confirmed;
      });
      final place = await app.reverseGeocode(spot.lat, spot.lng);
      if (!mounted) return;
      _fill(place);
      _say(
        spot.confirmed ? context.tr('loc.saved') : context.tr('loc.savedGps', {'m': '${(spot.accuracy ?? 0).round()}'}),
      );
    } on LocationProblem catch (e) {
      _say(context.tr(e.key), error: true);
    } on ApiException catch (e) {
      _say(e.message, error: true);
    } catch (_) {
      _say(context.tr('loc.failed'), error: true);
    } finally {
      if (mounted) setState(() => _locating = false);
    }
  }

  Future<void> _findShort() async {
    final app = context.read<AppState>();
    final short = _shortAddress.text.replaceAll(RegExp(r'\s+'), '').toUpperCase();
    if (!RegExp(r'^[A-Z]{4}\d{4}$').hasMatch(short)) {
      _say(context.tr('na.bad'), error: true);
      return;
    }
    _shortAddress.text = short;
    setState(() => _findingShort = true);
    try {
      final found = await app.lookUpShortAddress(short);
      if (found.isEmpty) {
        _say(context.tr('ab.shortKept'));
        return;
      }
      if ('${found['building_number'] ?? ''}'.isNotEmpty) _building.text = '${found['building_number']}';
      if ('${found['additional_number'] ?? ''}'.isNotEmpty) _additional.text = '${found['additional_number']}';
      Map<String, dynamic> region = const {};
      final lat = (found['lat'] as num?)?.toDouble();
      final lng = (found['lng'] as num?)?.toDouble();
      if (lat != null && lng != null) {
        if (_lat == null) {
          setState(() {
            _lat = lat;
            _lng = lng;
            _accuracy = null;
            _confirmed = false;
          });
        }
        region = await app.reverseGeocode(lat, lng).catchError((_) => <String, dynamic>{});
      }
      final buildingStreet = [
        found['building_number'],
        found['street'],
      ].where((v) => v != null && '$v'.isNotEmpty).join(' ');
      _fill({
        ...found,
        'state': region['state'],
      }, street: [buildingStreet, found['district']].where((v) => v != null && '$v'.isNotEmpty).join(', '));
      _say(context.tr('na.found'));
    } on ApiException catch (e) {
      _say(e.message, error: true);
    } catch (_) {
      _say(context.tr('na.notFound'), error: true);
    } finally {
      if (mounted) setState(() => _findingShort = false);
    }
  }

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    final app = context.read<AppState>();
    final address = SavedAddress(
      id: widget.address?.id ?? 0,
      label: _label,
      labelName: _label == 'other' ? _placeName.text.trim() : '',
      firstName: _first.text.trim(),
      lastName: _last.text.trim(),
      email: _email.text.trim(),
      company: _company.text.trim(),
      street: _street.text.trim(),
      state: _region ?? '',
      city: _city.text.trim(),
      postcode: normalisePhone(_postcode.text.trim()),
      phone: normalisePhone(_phone.text),
      isDefault: _isDefault,
      lat: _lat,
      lng: _lng,
      accuracy: _accuracy,
      confirmed: _confirmed,
      shortAddress: _shortAddress.text.replaceAll(RegExp(r'\s+'), '').toUpperCase(),
      building: normalisePhone(_building.text.trim()),
      additional: normalisePhone(_additional.text.trim()),
    );
    setState(() => _busy = true);
    try {
      final saved = await app.saveBookAddress(address);
      if (mounted) Navigator.of(context).pop(saved);
    } catch (e) {
      if (mounted) showError(context, e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final region = saudiRegions.where((r) => r.code == _region).firstOrNull;
    return Scaffold(
      appBar: AppBar(title: Text(context.t(_editing ? 'ab.edit' : 'ab.add'))),
      body: AbsorbPointer(
        absorbing: _busy,
        child: Form(
          key: _form,
          child: ListView(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
            children: [
              Text(context.t('ab.saveAs'), style: const TextStyle(fontWeight: FontWeight.w700)),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                children: [
                  for (final label in const ['home', 'office', 'other'])
                    ChoiceChip(
                      avatar: Icon(addressIcon(label), size: 18, color: _label == label ? Colors.white : Brand.navy),
                      label: Text(context.t('ab.$label')),
                      selected: _label == label,
                      showCheckmark: false,
                      selectedColor: Brand.navy,
                      labelStyle: TextStyle(
                        color: _label == label ? Colors.white : Brand.navy,
                        fontWeight: FontWeight.w600,
                      ),
                      onSelected: (_) => setState(() => _label = label),
                    ),
                ],
              ),
              if (_label == 'other')
                Padding(
                  padding: const EdgeInsets.only(top: 10),
                  child: TextFormField(
                    controller: _placeName,
                    maxLength: 40,
                    decoration: InputDecoration(
                      labelText: context.t('ab.placeName'),
                      hintText: context.t('ab.placeHint'),
                      counterText: '',
                    ),
                  ),
                ),
              const SizedBox(height: 16),
              _section(context.t('ab.where')),
              Container(
                margin: const EdgeInsets.only(bottom: 12),
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: Brand.amberSoft,
                  border: Border.all(color: Brand.amber),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    FilledButton.icon(
                      style: FilledButton.styleFrom(backgroundColor: Brand.navy),
                      onPressed: _locating ? null : _useLocation,
                      icon: _locating
                          ? const SizedBox(
                              width: 16,
                              height: 16,
                              child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                            )
                          : Icon(_lat == null ? Icons.my_location_rounded : Icons.edit_location_alt_rounded),
                      label: Text(context.t(_locating ? 'loc.locating' : (_lat == null ? 'loc.use' : 'ab.movePin'))),
                    ),
                    if (_lat != null && _note == null)
                      Padding(
                        padding: const EdgeInsets.only(top: 6),
                        child: Text(
                          context.t('ab.pinSet'),
                          style: TextStyle(fontSize: 13, color: Colors.green.shade800),
                        ),
                      ),
                    if (_note != null)
                      Padding(
                        padding: const EdgeInsets.only(top: 6),
                        child: Text(
                          _note!,
                          style: TextStyle(fontSize: 13, color: _noteError ? Brand.sale : Colors.green.shade800),
                        ),
                      ),
                  ],
                ),
              ),
              _field(_street, 'checkout.street', validator: _required),
              Padding(
                padding: const EdgeInsets.only(bottom: 4),
                child: Text(context.t('na.title'), style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
              ),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: TextFormField(
                        controller: _shortAddress,
                        textCapitalization: TextCapitalization.characters,
                        maxLength: 8,
                        decoration: InputDecoration(
                          labelText: context.t('na.short'),
                          hintText: 'RRRD2929',
                          counterText: '',
                        ),
                        onFieldSubmitted: (_) => _findShort(),
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Padding(
                    padding: const EdgeInsets.only(top: 6),
                    child: OutlinedButton(
                      style: OutlinedButton.styleFrom(minimumSize: const Size(0, 48)),
                      onPressed: _findingShort ? null : _findShort,
                      child: Text(context.t('na.find')),
                    ),
                  ),
                ],
              ),
              Row(
                children: [
                  Expanded(child: _field(_building, 'na.building', keyboard: TextInputType.number)),
                  const SizedBox(width: 8),
                  Expanded(child: _field(_additional, 'na.additional', keyboard: TextInputType.number)),
                ],
              ),
              Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: DropdownButtonFormField<String>(
                  key: ValueKey('region-$_fillTick'),
                  initialValue: _region,
                  isExpanded: true,
                  decoration: InputDecoration(labelText: context.t('checkout.region')),
                  items: saudiRegions
                      .map((r) => DropdownMenuItem(value: r.code, child: Text(r.label(app.locale))))
                      .toList(),
                  onChanged: (v) => setState(() => _region = v),
                  validator: _required,
                ),
              ),
              Autocomplete<String>(
                key: ValueKey('city-$_fillTick'),
                initialValue: TextEditingValue(text: _city.text),
                optionsBuilder: (value) => (region?.cities ?? const <String>[]).where(
                  (c) => c.toLowerCase().contains(value.text.toLowerCase()),
                ),
                onSelected: (v) => _city.text = v,
                fieldViewBuilder: (context, controller, focus, onSubmit) => Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: TextFormField(
                    controller: controller,
                    focusNode: focus,
                    decoration: InputDecoration(labelText: context.t('checkout.city')),
                    onChanged: (v) => _city.text = v,
                    validator: _required,
                  ),
                ),
              ),
              _field(
                _postcode,
                'checkout.postcode',
                keyboard: TextInputType.number,
                validator: (v) {
                  if (_required(v) != null) return _required(v);
                  return RegExp(r'^\d{5}$').hasMatch(normalisePhone(v!)) ? null : context.tr('checkout.bad.postcode');
                },
              ),
              const SizedBox(height: 8),
              _section(context.t('ab.contact')),
              Row(
                children: [
                  Expanded(child: _field(_first, 'checkout.first', validator: _required)),
                  const SizedBox(width: 8),
                  Expanded(child: _field(_last, 'checkout.last', validator: _required)),
                ],
              ),
              _field(
                _phone,
                'checkout.phone',
                keyboard: TextInputType.phone,
                validator: (v) {
                  if (_required(v) != null) return _required(v);
                  return _phonePattern.hasMatch(normalisePhone(v!)) ? null : context.tr('checkout.bad.phone');
                },
              ),
              _field(
                _email,
                'checkout.email',
                keyboard: TextInputType.emailAddress,
                validator: (v) {
                  if (_required(v) != null) return _required(v);
                  return RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(v!.trim())
                      ? null
                      : context.tr('checkout.bad.email');
                },
              ),
              _field(_company, 'checkout.company'),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                value: _isDefault,
                onChanged: (v) => setState(() => _isDefault = v),
                title: Text(context.t('ab.makeDefault')),
              ),
              if (!app.signedIn)
                Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: Text(context.t('ab.guestNote'), style: const TextStyle(fontSize: 12, color: Brand.grey)),
                ),
              const SizedBox(height: 4),
              FilledButton(
                onPressed: _busy ? null : _save,
                child: _busy
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                      )
                    : Text(context.t('ab.save')),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _section(String title) => Padding(
    padding: const EdgeInsets.only(bottom: 8),
    child: Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
  );

  Widget _field(
    TextEditingController c,
    String label, {
    TextInputType? keyboard,
    String? Function(String?)? validator,
  }) => Padding(
    padding: const EdgeInsets.only(bottom: 10),
    child: TextFormField(
      controller: c,
      keyboardType: keyboard,
      decoration: InputDecoration(labelText: context.t(label)),
      validator: validator,
    ),
  );
}

/// "My addresses" in the account: add, change, delete and choose the default.
class AddressBookScreen extends StatefulWidget {
  const AddressBookScreen({super.key});

  @override
  State<AddressBookScreen> createState() => _AddressBookScreenState();
}

class _AddressBookScreenState extends State<AddressBookScreen> {
  late Future<List<SavedAddress>> _future;

  @override
  void initState() {
    super.initState();
    _future = context.read<AppState>().addresses();
  }

  void _reload() => setState(() => _future = context.read<AppState>().addresses());

  Future<void> _edit([SavedAddress? address]) async {
    final saved = await editAddress(context, address: address);
    if (saved != null) _reload();
  }

  Future<void> _delete(SavedAddress address) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(context.t('ab.deleteAsk')),
        content: Text('${addressTitle(context, address)} · ${address.summary}'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(context.t('ab.cancel'))),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: Brand.sale),
            onPressed: () => Navigator.pop(context, true),
            child: Text(context.t('ab.delete')),
          ),
        ],
      ),
    );
    if (ok != true || !mounted) return;
    try {
      await context.read<AppState>().deleteAddress(address);
      _reload();
    } catch (e) {
      if (mounted) showError(context, e);
    }
  }

  Future<void> _makeDefault(SavedAddress address) async {
    try {
      await context.read<AppState>().setDefaultAddress(address);
      _reload();
    } catch (e) {
      if (mounted) showError(context, e);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.t('ab.myAddresses'))),
      floatingActionButton: FloatingActionButton.extended(
        backgroundColor: Brand.navy,
        foregroundColor: Colors.white,
        onPressed: () => _edit(),
        icon: const Icon(Icons.add_location_alt_rounded),
        label: Text(context.t('ab.add')),
      ),
      body: FutureBuilder<List<SavedAddress>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
          if (snapshot.hasError) {
            return Center(
              child: TextButton(onPressed: _reload, child: Text(context.t('ab.retry'))),
            );
          }
          final list = snapshot.data ?? const [];
          if (list.isEmpty) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(32),
                child: Text(
                  context.t('ab.empty'),
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: Brand.grey),
                ),
              ),
            );
          }
          return ListView.separated(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 96),
            itemCount: list.length,
            separatorBuilder: (_, _) => const SizedBox(height: 10),
            itemBuilder: (context, i) {
              final address = list[i];
              return AddressCard(
                address: address,
                onEdit: () => _edit(address),
                trailing: PopupMenuButton<String>(
                  onSelected: (v) => v == 'default' ? _makeDefault(address) : _delete(address),
                  itemBuilder: (context) => [
                    if (!address.isDefault) PopupMenuItem(value: 'default', child: Text(context.t('ab.makeDefault'))),
                    PopupMenuItem(value: 'delete', child: Text(context.t('ab.delete'))),
                  ],
                ),
              );
            },
          );
        },
      ),
    );
  }
}
