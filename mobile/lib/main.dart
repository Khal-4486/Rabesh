import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'app.dart';
import 'core/storage.dart';
import 'providers.dart';

/// App entrypoint. Opens [Storage] before the first frame and injects it into
/// the Riverpod graph by overriding [storageProvider], so every downstream
/// provider (API client, services, auth) resolves synchronously.
Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  final storage = await Storage.create();

  runApp(
    ProviderScope(
      overrides: [
        storageProvider.overrideWithValue(storage),
      ],
      child: const RabeshApp(),
    ),
  );
}
