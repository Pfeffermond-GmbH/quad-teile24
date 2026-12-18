#!/usr/bin/env python3
"""Cross-branch consistency guard for SwagPlatformSecurity fix "fixed-in" versions.

`AbstractSecurityFix::isValidForVersion()` compares the running core version against
`getShopwareVersionWhereThisIssueWasFixed()` with `<=`, so that value must be the FIRST core version
that contains the fix. A fix that uses the LAST VULNERABLE version instead deactivates one core
version too early, leaving that still-unpatched version unprotected even with the latest plugin.

A given advisory is fixed in one release that maps to one core version per supported line, so every
fix of the same release cohort must share the same fixed-in on each line. The check runs both ways, so
it catches an off-by-one in *either* direction:

  * Too LOW (deactivates early → a still-vulnerable core is left unprotected): grouping by the trunk
    fixed-in, a 3.x or 2.x sibling that deviates is flagged — e.g. GHSA-7fcf AdminPrivilegedWriteFix
    shipped 3.x=6.6.10.31 while its cohort siblings use 6.6.10.32.
  * Too HIGH (stays active one patch too long → over-protects / drifts from the native fix): grouping
    by the 3.x fixed-in, a trunk sibling that deviates is flagged — e.g. GHSA-28fx ExtensionApiAuthToken
    shipped trunk=6.7.17.0 while its 6.6.10.32-cohort siblings use 6.7.16.1 (the native fix shipped in
    6.7.16.1). 3.x is the secondary grouping key because its versions are real releases (unlike 2.x,
    which is full of always-on markers).

On 2.x, a fix that is active across *all* 6.5 versions is expressed with an "always-on" marker
(6.5.99.99, or a value whose major.minor is above 6.5, or a *.99 patch). Those are equivalent and are
normalised out, so only real 6.5.8.x fix versions are compared; 6.6 always-on markers are likewise not
used as a grouping key.

This is an internal cross-branch consistency check: it catches a value that disagrees with its cohort,
but not a whole cohort that is uniformly wrong, nor a fix that exists on only one line (no sibling to
compare). Reads each fix's fixed-in on origin/trunk, origin/3.x and origin/2.x (the workflow fetches
them).
"""
import collections
import re
import subprocess
import sys

# Any PHP class under src/Fixes/ is a candidate; a concrete fix is identified by the presence of
# getShopwareVersionWhereThisIssueWasFixed() below (not by a "*Fix" filename — several real fixes are
# named differently, e.g. DetectPathTraversalInZipFiles, MediaAggregations, CheckSubscriptionCustomerCSRF).
FIX_RE = re.compile(r"^src/Fixes/.*\.php$")
VER_RE = re.compile(
    r"getShopwareVersionWhereThisIssueWasFixed\(\)\s*:\s*string\s*\{.*?return\s*'([^']+)'",
    re.S,
)


def git(*args: str) -> str:
    return subprocess.run(["git", *args], capture_output=True, text=True).stdout


def fixed_in_for(branch: str) -> dict:
    result = {}
    for path in git("ls-tree", "-r", "--name-only", f"origin/{branch}").splitlines():
        if not FIX_RE.search(path):
            continue
        match = VER_RE.search(git("show", f"origin/{branch}:{path}"))
        if match:
            result[path.rsplit("/", 1)[-1][:-4]] = match.group(1)
    return result


def is_always_on(ver: str, line: tuple) -> bool:
    # a value that keeps the fix active for every version of `line` (not a real fix boundary on it):
    # a different major.minor, or a *.9x sentinel patch.
    parts = [int(p) for p in ver.split(".")]
    return parts[:2] != list(line) or (len(parts) >= 4 and parts[3] >= 90)


# which line's patch versions each branch's fixed-in refers to
LINE = {"trunk": (6, 7), "3.x": (6, 6), "2.x": (6, 5)}


def deviations(maps, group_branch, check_branch):
    """Group fixes by their `group_branch` fixed-in; within each cohort the `check_branch` values must
    agree, so a sibling that deviates is flagged. A cohort keyed by an always-on marker is skipped (it
    is not a real release train), as are always-on values on the checked side (equivalent, not a
    deviation)."""
    cohorts = collections.defaultdict(list)
    for cls, ver in maps[group_branch].items():
        if is_always_on(ver, LINE[group_branch]):
            continue
        cohorts[ver].append(cls)
    out = []
    for group_ver, classes in sorted(cohorts.items()):
        present = {
            c: maps[check_branch][c]
            for c in classes
            if maps[check_branch].get(c) is not None and not is_always_on(maps[check_branch][c], LINE[check_branch])
        }
        counts = collections.Counter(present.values())
        if len(counts) <= 1:
            continue
        expected, _ = counts.most_common(1)[0]
        for cls, ver in present.items():
            if ver != expected:
                out.append(f"  FAIL {cls}: {group_branch}={group_ver}; {check_branch} cohort uses {expected} but this uses {ver}")
    return out


def main() -> int:
    maps = {b: fixed_in_for(b) for b in ("trunk", "3.x", "2.x")}
    if not maps["trunk"] or not maps["3.x"]:
        print("::error::missing fix classes on origin/trunk or origin/3.x — are the branches fetched?")
        return 2

    # Too-low direction: trunk cohort -> its 3.x / 2.x siblings must agree (catches 7fcf).
    problems = deviations(maps, "trunk", "3.x")
    problems += deviations(maps, "trunk", "2.x")
    # Too-high direction: 3.x cohort -> its trunk siblings must agree (catches #403 / GHSA-28fx).
    problems += deviations(maps, "3.x", "trunk")

    if problems:
        print("Inconsistent fixed-in versions across branches (likely a fix-boundary off-by-one):")
        print("\n".join(sorted(set(problems))))
        print("\nSet the deviating fix's getShopwareVersionWhereThisIssueWasFixed() to the cohort value.")
        return 1

    print("fixed-in versions are consistent across trunk/3.x/2.x cohorts.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
