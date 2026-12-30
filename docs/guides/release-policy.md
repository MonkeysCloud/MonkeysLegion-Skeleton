# MonkeysLegion release policy

**The MonkeysLegion framework, skeleton, and starter kits stay on the 2.x release line.** Publish backwards-compatible features as 2.x minor releases and fixes as 2.x patch releases. No 3.x release is planned. Roadmap phase numbers describe work milestones, not software versions: Phase 3 features can ship in 2.x.

- Preserve supported public APIs, configuration, and PHP compatibility in 2.x. Add replacements alongside existing APIs and document deprecations and migration steps. Defer breaking changes rather than relabeling them as a minor release.
- Components with their own versioning retain it. A framework or starter release does not renumber dependencies: for example, Live Starter 2.4.0 uses WebAuthn 1.0.0. Existing tags and published release history are unchanged.
- Publish and verify component dependencies before updating a starter that consumes them. Verify the exact release with a clean Composer install through the normal distribution channel.
- See the [security policy](https://github.com/MonkeysCloud/MonkeysLegion-Skeleton/blob/main/SECURITY.md) for reporting and currently supported releases. Support windows are announced separately; they are not tied to a future major release.
