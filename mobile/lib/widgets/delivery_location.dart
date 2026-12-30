import 'dart:async';

import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:google_maps_flutter/google_maps_flutter.dart';

import '../config.dart';
import '../l10n/strings.dart';
import '../theme.dart';

/// A spot on the map with how sure we are about it.
class DeliverySpot {
  DeliverySpot(this.lat, this.lng, {this.accuracy, this.confirmed = false});

  final double lat;
  final double lng;

  /// GPS accuracy in metres, when the spot came straight from GPS.
  final double? accuracy;

  /// True when the customer moved or accepted the pin on the map.
  final bool confirmed;
}

/// Why the phone's location could not be read.
class LocationProblem implements Exception {
  LocationProblem(this.key);

  /// Translation key of the message to show.
  final String key;
}

/// Reads GPS for up to ten seconds and keeps the most accurate fix, stopping early at 15 m.
Future<Position> bestGpsFix() async {
  if (!await Geolocator.isLocationServiceEnabled()) throw LocationProblem('loc.off');
  var permission = await Geolocator.checkPermission();
  if (permission == LocationPermission.denied) permission = await Geolocator.requestPermission();
  if (permission == LocationPermission.denied || permission == LocationPermission.deniedForever) {
    throw LocationProblem('loc.denied');
  }
  Position? best;
  final done = Completer<void>();
  final sub =
      Geolocator.getPositionStream(
        locationSettings: const LocationSettings(accuracy: LocationAccuracy.best, distanceFilter: 0),
      ).listen(
        (p) {
          if (best == null || p.accuracy < best!.accuracy) best = p;
          if (p.accuracy <= 15 && !done.isCompleted) done.complete();
        },
        onError: (_) {
          if (!done.isCompleted) done.complete();
        },
      );
  await done.future.timeout(const Duration(seconds: 10), onTimeout: () {});
  await sub.cancel();
  best ??= await Geolocator.getCurrentPosition(
    locationSettings: const LocationSettings(accuracy: LocationAccuracy.best, timeLimit: Duration(seconds: 15)),
  );
  return best!;
}

/// GPS first, then (when the build has a Maps key) a full-screen map to confirm the exact door.
/// Returns null when the customer cancels.
Future<DeliverySpot?> pickDeliverySpot(BuildContext context) async {
  final fix = await bestGpsFix();
  final gps = DeliverySpot(fix.latitude, fix.longitude, accuracy: fix.accuracy);
  if (!AppConfig.mapsEnabled || !context.mounted) return gps;
  return Navigator.of(context).push<DeliverySpot>(MaterialPageRoute(fullscreenDialog: true, builder: (_) => _PinScreen(gps)));
}

class _PinScreen extends StatefulWidget {
  const _PinScreen(this.gps);

  final DeliverySpot gps;

  @override
  State<_PinScreen> createState() => _PinScreenState();
}

class _PinScreenState extends State<_PinScreen> {
  late LatLng _centre = LatLng(widget.gps.lat, widget.gps.lng);
  GoogleMapController? _map;

  @override
  Widget build(BuildContext context) {
    final metres = (widget.gps.accuracy ?? 0).round();
    final weak = metres > 50;
    final gps = LatLng(widget.gps.lat, widget.gps.lng);
    return Scaffold(
      appBar: AppBar(title: Text(context.t('loc.title'))),
      body: Stack(
        children: [
          GoogleMap(
            initialCameraPosition: CameraPosition(target: gps, zoom: 19),
            mapType: MapType.hybrid,
            myLocationEnabled: true,
            myLocationButtonEnabled: false,
            zoomControlsEnabled: false,
            onMapCreated: (c) => _map = c,
            onCameraMove: (p) => _centre = p.target,
            circles: {
              Circle(
                circleId: const CircleId('gps'),
                center: gps,
                radius: widget.gps.accuracy ?? 0,
                strokeColor: Brand.amber,
                strokeWidth: 1,
                fillColor: Brand.amber.withValues(alpha: 0.12),
              ),
            },
          ),
          const IgnorePointer(
            child: Center(
              child: Padding(
                padding: EdgeInsets.only(bottom: 46),
                child: Icon(Icons.location_on_rounded, size: 52, color: Brand.navy),
              ),
            ),
          ),
          Positioned(
            right: 16,
            top: 16,
            child: FloatingActionButton.small(
              heroTag: 'gps',
              backgroundColor: Colors.white,
              onPressed: () => _map?.animateCamera(CameraUpdate.newLatLng(gps)),
              tooltip: context.tr('loc.mySpot'),
              child: const Icon(Icons.my_location_rounded, color: Brand.navy),
            ),
          ),
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(context.t('loc.drag'), style: const TextStyle(fontSize: 13)),
              const SizedBox(height: 4),
              Text(
                context.t(weak ? 'loc.weak' : 'loc.accuracy', {'m': '$metres'}),
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: weak ? const Color(0xFFB45309) : Colors.green.shade700,
                ),
              ),
              const SizedBox(height: 10),
              FilledButton.icon(
                icon: const Icon(Icons.check_rounded),
                label: Text(context.t('loc.confirm')),
                onPressed: () => Navigator.of(context).pop(DeliverySpot(_centre.latitude, _centre.longitude, confirmed: true)),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
