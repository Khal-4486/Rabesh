import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';

/// A rounded, aspect-correct thumbnail for a part image. Falls back to a neutral
/// placeholder icon while loading, on error, or when [url] is null/empty — so
/// listings never show a broken image.
class PartThumbnail extends StatelessWidget {
  const PartThumbnail({
    super.key,
    required this.url,
    this.width,
    this.height,
    this.borderRadius,
    this.fit = BoxFit.cover,
  });

  final String? url;
  final double? width;
  final double? height;
  final BorderRadius? borderRadius;
  final BoxFit fit;

  @override
  Widget build(BuildContext context) {
    final radius = borderRadius ?? BorderRadius.circular(12);
    final placeholder = _Placeholder(width: width, height: height);

    final child = (url == null || url!.isEmpty)
        ? placeholder
        : CachedNetworkImage(
            imageUrl: url!,
            width: width,
            height: height,
            fit: fit,
            placeholder: (_, __) => _Placeholder(
              width: width,
              height: height,
              showSpinner: true,
            ),
            errorWidget: (_, __, ___) => placeholder,
          );

    return ClipRRect(borderRadius: radius, child: child);
  }
}

class _Placeholder extends StatelessWidget {
  const _Placeholder({this.width, this.height, this.showSpinner = false});

  final double? width;
  final double? height;
  final bool showSpinner;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Container(
      width: width,
      height: height,
      color: scheme.surfaceContainerHighest,
      alignment: Alignment.center,
      child: showSpinner
          ? const SizedBox(
              width: 22,
              height: 22,
              child: CircularProgressIndicator(strokeWidth: 2.5),
            )
          : Icon(
              Icons.settings_rounded,
              size: 32,
              color: scheme.onSurfaceVariant.withValues(alpha: 0.5),
            ),
    );
  }
}
