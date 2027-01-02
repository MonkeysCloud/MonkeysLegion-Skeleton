# Export documentation for coding agents

For day-to-day coding, use the [agent workflow](agent-workflow.md). Start with the index and retrieve individual guides; the full bundle is optional.

The skeleton can build a portable documentation snapshot from a curated list of public guides. Use Node.js 20 or later. Run the exporter from the documentation source that matches the release you are preparing:

```sh
node bin/export-agent-docs.mjs --version 2.3.1 --out build/agent-docs
node --test bin/tests/export-agent-docs.test.mjs
```

The version must be an exact 2.x release number. It labels the output; it does not check out a tag or assert that the current docs match that release. Use a clean source checkout in release automation. The exporter creates `build/agent-docs/2.3.1/llms.txt`, `llms-full.txt`, and the Markdown guides referenced by the index. It will not overwrite an existing version.

## Build a multi-version static bundle

Check out the verified release tags into separate directories, then pass those checkouts to the site builder. For example, with checkouts for `2.2.0` and `2.2.1`:

```sh
node bin/build-agent-docs-site.mjs \
  --release 2.2.0=/path/to/skeleton-2.2.0 \
  --release 2.2.1=/path/to/skeleton-2.2.1 \
  --latest 2.2.1 \
  --out build/agent-docs-site
node --test bin/tests/build-agent-docs-site.test.mjs
```

`--latest` explicitly selects the default shown by `/llms.txt` and `/llms-full.txt`; it must be a version included in the bundle. Each release also has its own index, combined document, and Markdown guides (for example, `/2.2.0/guides/routing.md`). The output directory must not already exist. For a new deployment, build into a fresh directory with all versions you intend to keep available.

## Build and rehearse a release artifact

The **Build versioned agent docs artifact** workflow takes an exact default tag and a space-separated list of Skeleton tags. It builds from committed guides in those tags, checks the result over loopback HTTP, and uploads an artifact. A manual run from `main` with **publish** enabled also deploys to GitHub Pages after the checks pass. Pull requests and ordinary pushes never deploy. To rehearse locally with Node.js 20+, Git, Docker and curl:

```sh
out="$(mktemp -d)/site"
bash bin/build-agent-docs-release.sh "$out" 2.2.1 2.2.0 2.2.1
bash bin/tests/agent-docs-nginx-rehearsal.sh "$out" 2.2.1 2.2.0
```

The build prints the commit behind every tag. The Nginx rehearsal checks the default and retained guides, media types, cache headers, and 404 responses outside the public paths. It removes its loopback-only container when it finishes.

For GitHub Pages, configure **Settings → Pages → Source → GitHub Actions**, then dispatch the workflow from `main` with **publish** enabled. At the deployment URL, check `/llms.txt`, `/llms-full.txt`, and a retained release’s Markdown URL. On Pages these paths are relative to the repository site, and GitHub controls the response headers.

For another static host, review and deploy the whole artifact. The [example Nginx configuration](../../docker/agent-docs/default.conf) serves it from `/srv/agent-docs` on port 8080; terminate public TLS at the deployment ingress. Keep all published version directories in each deployment, retain the previous artifact for rollback, and rerun the HTTP smoke test against the deployed URL before switching traffic. The scripts only read curated guides, not roadmap notes, private review material, or environment configuration. They do not deploy a site or add `Accept: text/markdown` negotiation to existing HTML URLs.
