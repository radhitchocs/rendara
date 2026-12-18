import Foundation
import PDFKit
// swift pdftext.swift <pdf> <headings.json> <out.json> : first page (1-based, printed number = index) where each heading appears, skipping TOC pages
let a = CommandLine.arguments
let doc = PDFDocument(url: URL(fileURLWithPath: a[1]))!
let heads = try! JSONSerialization.jsonObject(with: Data(contentsOf: URL(fileURLWithPath: a[2]))) as! [String]
func norm(_ s: String) -> String { s.uppercased().components(separatedBy: .whitespacesAndNewlines).filter { !$0.isEmpty }.joined(separator: " ") }
var texts: [String] = []
for i in 0..<doc.pageCount { texts.append(norm(doc.page(at: i)?.string ?? "")) }
let tocEnd = texts.lastIndex(where: { $0.contains("DAFTAR ISI") }) ?? 1
var result: [String: Int] = [:]
var from = tocEnd + 1
for h in heads {
  let key = norm(h)
  if let idx = (from..<texts.count).first(where: { texts[$0].contains(key) }) { result[h] = idx + 1; from = idx }
}
try! JSONSerialization.data(withJSONObject: result).write(to: URL(fileURLWithPath: a[3]))
print("found", result.count, "of", heads.count)
